<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\FermetureModel;
use Bungalows\Model\ReservationModel;
use Bungalows\Model\SaisonModel;
use Exception;
use PDO;
use PDOException;
use Throwable;

class ReservationService
{
    private ReservationModel $reservationModel;
    private BungalowsModel $bungalowModel;
    private TarificationService $tarificationService;
    private FermetureModel $fermetureModel;
    private SaisonModel $saisonModel;

    public function __construct(
        ?ReservationModel $reservationModel = null,
        ?BungalowsModel $bungalowModel = null,
        ?TarificationService $tarificationService = null,
        ?FermetureModel $fermetureModel = null,
        ?PDO $db = null,
        ?SaisonModel $saisonModel = null
    ) {
        $this->reservationModel = $reservationModel ?? new ReservationModel($db);
        $sharedDb = $db ?? $this->reservationModel->getDb();
        $this->bungalowModel = $bungalowModel ?? new BungalowsModel($sharedDb);
        $this->saisonModel = $saisonModel ?? new SaisonModel($sharedDb);
        $this->tarificationService = $tarificationService ?? new TarificationService(
            $this->bungalowModel,
            $this->saisonModel,
            db: $sharedDb
        );
        $this->fermetureModel = $fermetureModel ?? new FermetureModel($sharedDb);
    }

    public function validerDateReservation(array $reservation, ?string $dateJour = null): void
    {
        $arrivee = (string) ($reservation['arrivee'] ?? '');
        $depart = (string) ($reservation['depart'] ?? '');

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            throw new Exception('Date arrivée et départ obligatoires.');
        }

        $duree = Dates::ecartJours($arrivee, $depart);
        if ($duree <= 0) {
            throw new Exception('La date de départ doit être supérieure à la date d’arrivée.');
        }

        $dateReference = $this->resoudreDateJour($reservation, $dateJour);
        if (Dates::lire($dateReference) === null) {
            throw new Exception('Date du jour invalide.');
        }
        if (Dates::ecartJours($dateReference, $arrivee) < 0) {
            throw new Exception('La date d’arrivée ne peut pas être dans le passé.');
        }

        if ($duree > 30) {
            throw new Exception('Un séjour ne peut pas dépasser 30 nuits.');
        }
    }

    public function validerCapaciteBungalow(array $reservation): array
    {
        $bungalow = $this->bungalowModel->getById((int) ($reservation['id_bungalow'] ?? 0));

        if (!is_array($bungalow)) {
            throw new Exception('Bungalow introuvable.');
        }

        $capaciteBungalow = (int) $bungalow['capacite'];
        $nbEnfant = (int) ($reservation['enfants'] ?? 0);
        $nbAdulte = (int) ($reservation['adultes'] ?? 0);

        if ($nbAdulte < 1) {
            throw new Exception('Il faut au moins un adulte.');
        }
        if ($nbEnfant < 0) {
            throw new Exception('Le nombre d’enfants ne peut pas être négatif.');
        }

        $nbPersonneTotal = $nbAdulte + (int) ceil($nbEnfant / 2);

        if ($capaciteBungalow < $nbPersonneTotal) {
            throw new Exception(
                "Le bungalow ne peut pas supporter ce nombre de personnes (bungalow : {$capaciteBungalow} / total : {$nbPersonneTotal})."
            );
        }

        return $bungalow;
    }

    public function verifierDisponibilite(
        string $debut,
        string $fin,
        int $bungalowId,
        ?int $ignorerReservationId = null
    ): void {
        $reservationsChevauchantes = $this->reservationModel
            ->getReservationQuiSeChevauchent($debut, $fin, $bungalowId, $ignorerReservationId);

        if (!empty($reservationsChevauchantes)) {
            throw new Exception('Il y a des dates de réservation qui se chevauchent pour ce bungalow.');
        }

        $fermeturesChevauchantes = $this->fermetureModel
            ->getFermeturesQuiSeChevauchent($debut, $fin, $bungalowId);

        if (!empty($fermeturesChevauchantes)) {
            throw new Exception('Le bungalow est fermé sur cette période.');
        }
    }

    public function calculerDevis(array $reservation, ?string $dateJour = null): array
    {
        $dateReference = $this->resoudreDateJour($reservation, $dateJour);
        $this->validerDateReservation($reservation, $dateReference);
        $bungalow = $this->validerCapaciteBungalow($reservation);

        $debut = (string) $reservation['arrivee'];
        $fin = (string) $reservation['depart'];
        $bungalowId = (int) $reservation['id_bungalow'];

        $this->verifierDisponibilite($debut, $fin, $bungalowId);

        $tarif = $this->tarificationService->calculerTarifReservation($reservation, $dateReference, $bungalow);
        if (!$tarif['sejour_minimal']['valide']) {
            throw new Exception((string) ($tarif['sejour_minimal']['message'] ?? 'Séjour minimal non respecté.'));
        }

        return $tarif;
    }

    /**
     * Évalue une demande de devis selon la procédure de validation (dates puis demande puis R7/R2).
     *
     * @return array{erreurs: array<int, string>, tarif: ?array<string, mixed>, reservable: bool}
     */
    public function evaluerDevis(array $reservation, ?string $dateJour = null): array
    {
        $bungalow = $this->bungalowModel->getById((int) ($reservation['id_bungalow'] ?? 0));
        if (!is_array($bungalow)) {
            return $this->refusDevis(['Bungalow introuvable.']);
        }

        $dateReference = $this->resoudreDateJour($reservation, $dateJour);
        $erreurDate = $this->verifierDatesDevis($reservation, $dateReference);
        if ($erreurDate !== null) {
            return $this->refusDevis([$erreurDate]);
        }

        $arrivee = (string) $reservation['arrivee'];
        $depart = (string) $reservation['depart'];
        $duree = Dates::ecartJours($arrivee, $depart);

        $erreursDemande = $this->collecterErreursDemande($reservation, $bungalow, $duree);
        if (!empty($erreursDemande)) {
            return $this->refusDevis($erreursDemande);
        }

        $tarif = $this->tarificationService->calculerTarifReservation($reservation, $dateReference, $bungalow);
        $erreursSejour = $this->collecterErreursSejourEtDisponibilite(
            $arrivee,
            $depart,
            (int) $bungalow['id'],
            $tarif
        );

        if (!empty($erreursSejour)) {
            return $this->refusDevis($erreursSejour);
        }

        return [
            'erreurs'    => [],
            'tarif'      => $tarif,
            'reservable' => true,
        ];
    }

    /**
     * @param array<int, string> $erreurs
     * @return array{erreurs: array<int, string>, tarif: null, reservable: bool}
     */
    private function refusDevis(array $erreurs): array
    {
        return [
            'erreurs'    => $erreurs,
            'tarif'      => null,
            'reservable' => false,
        ];
    }

    private function verifierDatesDevis(array $reservation, string $dateReference): ?string
    {
        $arrivee = (string) ($reservation['arrivee'] ?? '');
        $depart = (string) ($reservation['depart'] ?? '');

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return 'Date d’arrivée et date de départ obligatoires au format AAAA-MM-JJ.';
        }
        if (Dates::lire($dateReference) === null) {
            return 'Date du jour invalide.';
        }
        if (Dates::ecartJours($arrivee, $depart) <= 0) {
            return 'La date de départ doit être supérieure à la date d’arrivée.';
        }
        if (Dates::ecartJours($dateReference, $arrivee) < 0) {
            return 'La date d’arrivée ne peut pas être dans le passé.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $bungalow
     * @return array<int, string>
     */
    private function collecterErreursDemande(array $reservation, array $bungalow, int $duree): array
    {
        $erreurs = [];

        if ($duree > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }

        $nbAdulte = (int) ($reservation['adultes'] ?? 0);
        $nbEnfant = (int) ($reservation['enfants'] ?? 0);

        if ($nbAdulte < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($nbEnfant < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        $capaciteBungalow = (int) $bungalow['capacite'];
        $nbPersonneTotal = max(0, $nbAdulte) + (int) ceil(max(0, $nbEnfant) / 2);

        if ($capaciteBungalow < $nbPersonneTotal) {
            $erreurs[] = "Le bungalow ne peut pas supporter ce nombre de personnes (bungalow : {$capaciteBungalow} / total : {$nbPersonneTotal}).";
        }

        return $erreurs;
    }

    /**
     * @param array<string, mixed> $tarif
     * @return array<int, string>
     */
    private function collecterErreursSejourEtDisponibilite(
        string $debut,
        string $fin,
        int $bungalowId,
        array $tarif
    ): array {
        $erreurs = [];

        if (empty($tarif['sejour_minimal']['valide'])) {
            $erreurs[] = (string) ($tarif['sejour_minimal']['message'] ?? 'Séjour minimal non respecté.');
        }

        if (!empty($this->reservationModel->getReservationQuiSeChevauchent($debut, $fin, $bungalowId))) {
            $erreurs[] = 'Il y a des dates de réservation qui se chevauchent pour ce bungalow.';
        }

        if (!empty($this->fermetureModel->getFermeturesQuiSeChevauchent($debut, $fin, $bungalowId))) {
            $erreurs[] = 'Le bungalow est fermé sur cette période.';
        }

        return $erreurs;
    }

    public function insererReservation(array $reservation, ?string $dateJour = null): int
    {
        $dateReference = $this->resoudreDateJour($reservation, $dateJour);
        $this->validerDateReservation($reservation, $dateReference);

        return (int) $this->executerDansTransaction(function () use ($reservation, $dateReference): int {
            $bungalow = $this->validerCapaciteBungalow($reservation);

            $debut = (string) $reservation['arrivee'];
            $fin = (string) $reservation['depart'];
            $bungalowId = (int) $reservation['id_bungalow'];

            $this->verifierDisponibilite($debut, $fin, $bungalowId);

            $tarif = $this->tarificationService->calculerTarifReservation($reservation, $dateReference, $bungalow);
            if (!$tarif['sejour_minimal']['valide']) {
                throw new Exception((string) ($tarif['sejour_minimal']['message'] ?? 'Séjour minimal non respecté.'));
            }

            $payload = [
                'statut'  => 'CONFIRMEE',
                'net'     => (int) $tarif['net'],
                'taxe'    => (int) $tarif['taxe'],
                'verse'   => (int) $tarif['acompte'],
                'cree_le' => date('c'),
            ] + $reservation;

            return $this->reservationModel->saveReservation($payload);
        });
    }

    /**
     * Calcule la pénalité d'annulation, le remboursement et le reste dû (R13, R14).
     *
     * @return array{
     *   jours_avant: int,
     *   haute_saison: bool,
     *   pourcentage: int,
     *   penalite: int,
     *   remboursement: int,
     *   reste_du: int
     * }
     */
    public function calculerPenaliteAnnulation(int $net, int $verse, string $arrivee, string $dateAnnulation): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($dateAnnulation) === null) {
            throw new Exception('Date d’arrivée ou d’annulation invalide.');
        }

        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $saisonArrivee = $this->saisonModel->getSaisonNuit($arrivee);
        $majoration = is_array($saisonArrivee) ? (int) ($saisonArrivee['majoration'] ?? 100) : 100;
        $nomSaison = is_array($saisonArrivee) ? strtolower((string) ($saisonArrivee['nom'] ?? '')) : '';
        $hauteSaison = $majoration >= 150 || $nomSaison === 'haute';

        $facteur = $hauteSaison ? 2 : 1;
        if ($joursAvant >= 14 * $facteur) {
            $pourcentage = 0;
        } elseif ($joursAvant >= 7 * $facteur) {
            $pourcentage = 30;
        } elseif ($joursAvant >= 2 * $facteur) {
            $pourcentage = 70;
        } else {
            $pourcentage = 100;
        }

        $penalite = intdiv(max(0, $net) * $pourcentage + 50, 100);
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        return [
            'jours_avant'   => $joursAvant,
            'haute_saison'  => $hauteSaison,
            'pourcentage'   => $pourcentage,
            'penalite'      => $penalite,
            'remboursement' => $remboursement,
            'reste_du'      => $resteDu,
        ];
    }

    /**
     * Annule logiquement une réservation existante et enregistre pénalité et remboursement (R13, R14).
     *
     * @return array{
     *   id: int,
     *   annulee_le: string,
     *   jours_avant: int,
     *   haute_saison: bool,
     *   pourcentage: int,
     *   penalite: int,
     *   remboursement: int,
     *   reste_du: int
     * }
     */
    public function annulerReservation(int $id, ?string $dateJour = null): array
    {
        $dateAnnulation = ($dateJour !== null && $dateJour !== '') ? $dateJour : date('Y-m-d');
        if (Dates::lire($dateAnnulation) === null) {
            throw new Exception('Date d’annulation invalide.');
        }

        return $this->executerDansTransaction(function () use ($id, $dateAnnulation): array {
            $reservation = $this->reservationModel->getById($id);
            if (!is_array($reservation)) {
                throw new Exception('Réservation introuvable.');
            }

            if ((string) ($reservation['statut'] ?? '') === 'ANNULEE') {
                throw new Exception('Cette réservation est déjà annulée.');
            }

            if (Dates::ecartJours($dateAnnulation, (string) $reservation['depart']) <= 0) {
                throw new Exception('Impossible d’annuler un séjour déjà terminé.');
            }

            $calcul = $this->calculerPenaliteAnnulation(
                (int) $reservation['net'],
                (int) $reservation['verse'],
                (string) $reservation['arrivee'],
                $dateAnnulation
            );

            $this->reservationModel->annulerReservation(
                $id,
                $calcul['penalite'],
                $calcul['remboursement'],
                $dateAnnulation
            );

            return ['id' => $id, 'annulee_le' => $dateAnnulation] + $calcul;
        });
    }

    /**
     * Exécute une opération critique dans une transaction SQLite verrouillée par BEGIN IMMEDIATE.
     */
    private function executerDansTransaction(callable $operation): mixed
    {
        $db = $this->reservationModel->getDb();
        $transactionDemarree = false;

        if ($db instanceof PDO && !$db->inTransaction()) {
            try {
                $db->exec('BEGIN IMMEDIATE');
                $transactionDemarree = true;
            } catch (PDOException $e) {
                if (!str_contains($e->getMessage(), 'cannot start a transaction within a transaction')) {
                    throw new Exception(
                        'Impossible de traiter l’opération pour le moment : une autre transaction est en cours sur la base.',
                        0,
                        $e
                    );
                }
            }
        }

        try {
            $resultat = $operation();

            if ($transactionDemarree) {
                $db->exec('COMMIT');
                $transactionDemarree = false;
            }

            return $resultat;
        } catch (Throwable $e) {
            if ($transactionDemarree && $db instanceof PDO) {
                try {
                    $db->exec('ROLLBACK');
                } catch (Throwable) {
                }
            }

            throw $e;
        }
    }

    /**
     * Enregistre une réservation et retourne la ligne enregistrée en base.
     *
     * @return array<string, mixed>
     */
    public function enregistrerReservation(array $reservation, ?string $dateJour = null): array
    {
        $id = $this->insererReservation($reservation, $dateJour);
        $enregistree = $this->reservationModel->getById($id);

        return is_array($enregistree) ? $enregistree : ['id' => $id];
    }

    private function resoudreDateJour(array $reservation, ?string $dateJour): string
    {
        if ($dateJour !== null && $dateJour !== '') {
            return $dateJour;
        }
        if (isset($reservation['jour']) && $reservation['jour'] !== '') {
            return (string) $reservation['jour'];
        }

        return date('Y-m-d');
    }
}
