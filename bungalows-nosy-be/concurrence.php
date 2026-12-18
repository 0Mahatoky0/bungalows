<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Model\ReservationModel;
use Bungalows\Service\ReservationService;

function ouvrirConnexionFichier(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

$fichierTemp = sys_get_temp_dir() . '/bungalows_concurrence_' . getmypid() . '.sqlite';
if (file_exists($fichierTemp)) {
    unlink($fichierTemp);
}

try {
    $init = ouvrirConnexionFichier($fichierTemp);
    $init->exec((string) file_get_contents(__DIR__ . '/schema.sql'));
    $init->exec((string) file_get_contents(__DIR__ . '/seed.sql'));
    unset($init);

    $db1 = ouvrirConnexionFichier($fichierTemp);
    $db2 = ouvrirConnexionFichier($fichierTemp);

    $service1 = new ReservationService(db: $db1);
    $service2 = new ReservationService(db: $db2);
    $model1 = new ReservationModel($db1);
    $model2 = new ReservationModel($db2);

    $dateJour = '2026-12-18';

    echo "=== (a) Sans verrou : deux clients se croisent ===\n";
    $demandeSansVerrou1 = [
        'id_bungalow' => 2,
        'nom_client'  => 'Client A (sans verrou)',
        'email'       => 'clienta@exemple.mg',
        'arrivee'     => '2027-04-10',
        'depart'      => '2027-04-13',
        'adultes'     => 2,
        'enfants'     => 0,
        'net'         => 612000,
        'taxe'        => 12000,
        'verse'       => 184000,
    ];
    $demandeSansVerrou2 = [
        'nom_client' => 'Client B (sans verrou)',
        'email'      => 'clientb@exemple.mg',
    ] + $demandeSansVerrou1;

    // Les deux vérifient la disponibilité avant toute insertion
    $service1->verifierDisponibilite('2027-04-10', '2027-04-13', 2);
    $service2->verifierDisponibilite('2027-04-10', '2027-04-13', 2);

    // Puis les deux insèrent : la double réservation passe
    $idSansVerrou1 = $model1->saveReservation($demandeSansVerrou1);
    $idSansVerrou2 = $model2->saveReservation($demandeSansVerrou2);
    $nbSansVerrou = count($model1->getReservationQuiSeChevauchent('2027-04-10', '2027-04-13', 2));
    echo "Insertions créées sans verrou : #$idSansVerrou1 et #$idSansVerrou2 (conflits en base : $nbSansVerrou)\n\n";

    echo "=== (b) Avec transaction verrouillée (BEGIN IMMEDIATE) ===\n";
    $demandeProtegee1 = [
        'id_bungalow' => 2,
        'nom_client'  => 'Client A (protégé)',
        'email'       => 'clienta-pro@exemple.mg',
        'arrivee'     => '2027-05-10',
        'depart'      => '2027-05-13',
        'adultes'     => 2,
        'enfants'     => 0,
    ];
    $demandeProtegee2 = [
        'nom_client' => 'Client B (protégé)',
        'email'      => 'clientb-pro@exemple.mg',
    ] + $demandeProtegee1;

    // Connexion 1 démarre une réservation verrouillée (en cours)
    $db1->exec('BEGIN IMMEDIATE');
    echo "Client 1 a démarré sa transaction BEGIN IMMEDIATE (en cours)...\n";

    // Tant que la 1re transaction est en cours, la 2e demande est refusée
    try {
        $service2->insererReservation($demandeProtegee2, $dateJour);
        echo "ERREUR : Client 2 n'aurait pas dû réussir pendant le verrou !\n";
    } catch (Throwable $e) {
        echo 'Client 2 refusé pendant la transaction de Client 1 : ' . $e->getMessage() . "\n";
    }

    // Client 1 termine et valide sa réservation
    $idProtege1 = $service1->insererReservation($demandeProtegee1, $dateJour);
    $db1->exec('COMMIT');
    echo "Client 1 validé (réservation #$idProtege1).\n";

    // Si Client 2 réessaie après le COMMIT, le chevauchement est détecté
    try {
        $service2->insererReservation($demandeProtegee2, $dateJour);
        echo "ERREUR : Client 2 n'aurait pas dû passer après le COMMIT !\n";
    } catch (Throwable $e) {
        echo 'Client 2 refusé après COMMIT (chevauchement) : ' . $e->getMessage() . "\n";
    }

    $nbAvecVerrou = count($model1->getReservationQuiSeChevauchent('2027-05-10', '2027-05-13', 2));
    echo "Réservations confirmées sur la période protégée : $nbAvecVerrou\n";
} finally {
    if (file_exists($fichierTemp)) {
        unlink($fichierTemp);
    }
}
