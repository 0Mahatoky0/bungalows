<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\FermetureModel;
use Bungalows\Model\ReservationModel;
use Exception;
use PDO;
use Throwable;

class ReservationService
{
    private ReservationModel $reservationModel;
    private BungalowsModel $bungalowModel;
    private TarificationService $tarificationService;
    private FermetureModel $fermetureModel;

    public function __construct(
        ?ReservationModel $reservationModel = null,
        ?BungalowsModel $bungalowModel = null,
        ?TarificationService $tarificationService = null,
        ?FermetureModel $fermetureModel = null
    ) {
        $this->reservationModel = $reservationModel ?? new ReservationModel();
        $this->bungalowModel = $bungalowModel ?? new BungalowsModel();
        $this->tarificationService = $tarificationService ?? new TarificationService($this->bungalowModel);
        $this->fermetureModel = $fermetureModel ?? new FermetureModel();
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

    public function insererReservation(array $reservation, ?string $dateJour = null): int
    {
        $dateReference = $this->resoudreDateJour($reservation, $dateJour);
        $this->validerDateReservation($reservation, $dateReference);
        $bungalow = $this->validerCapaciteBungalow($reservation);

        $debut = (string) $reservation['arrivee'];
        $fin = (string) $reservation['depart'];
        $bungalowId = (int) $reservation['id_bungalow'];

        $tarif = $this->tarificationService->calculerTarifReservation($reservation, $dateReference, $bungalow);
        if (!$tarif['sejour_minimal']['valide']) {
            throw new Exception((string) ($tarif['sejour_minimal']['message'] ?? 'Séjour minimal non respecté.'));
        }

        $net = (int) $tarif['net'];
        $taxe = (int) $tarif['taxe'];
        $verse = (int) $tarif['acompte'];

        $db = $this->reservationModel->getDb();
        $transactionDemarree = false;

        if ($db instanceof PDO && !$db->inTransaction()) {
            $db->exec('BEGIN IMMEDIATE');
            $transactionDemarree = true;
        }

        try {
            $this->verifierDisponibilite($debut, $fin, $bungalowId);

            $payload = [
                'statut'  => 'CONFIRMEE',
                'net'     => $net,
                'taxe'    => $taxe,
                'verse'   => $verse,
                'cree_le' => date('c'),
            ] + $reservation;

            $id = $this->reservationModel->saveReservation($payload);

            if ($transactionDemarree) {
                $db->exec('COMMIT');
            }

            return $id;
        } catch (Throwable $e) {
            if ($transactionDemarree && $db->inTransaction()) {
                $db->exec('ROLLBACK');
            }

            throw $e;
        }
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
