<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\RemiseLongueDureeModel;
use Bungalows\Model\ReservationModel;
use Exception;

class ReservationService
{
    private ReservationModel $reservationModel;
    private BungalowsModel $bungalowModel;
    private RemiseLongueDureeModel $remiseModel;

    public function __construct()
    {
        $this->reservationModel = new ReservationModel();
        $this->bungalowModel = new BungalowsModel();
        $this->remiseModel = new RemiseLongueDureeModel();
    }

    public function validerDateReservation(array $reservation): void
    {
        $arrivee = $reservation['arrivee'] ?? null;
        $depart  = $reservation['depart'] ?? null;

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            throw new Exception('Date arrivée et départ obligatoires.');
        }
        if (Dates::ecartJours($arrivee, $depart) <= 0) {
            throw new Exception('La date de départ doit être supérieure à la date d’arrivée.');
        }
    }

    public function validerCapaciteBungalow(array $reservation): array
    {
        $bungalow = $this->bungalowModel->getById((int) $reservation['id_bungalow']);

        if ($bungalow === null) {
            throw new Exception('Bungalow introuvable.');
        }

        $capaciteBungalow = (int) $bungalow['capacite'];
        $nbEnfant = (int) ($reservation['enfants'] ?? 0);
        $nbAdulte = (int) ($reservation['adultes'] ?? 0);
        $nbPersonneTotal = $nbAdulte + (int) ceil($nbEnfant / 2);

        if ($capaciteBungalow < $nbPersonneTotal) {
            throw new Exception(
                "Le bungalow ne peut pas supporter ce nombre de personnes (bungalow : {$capaciteBungalow} / total : {$nbPersonneTotal})."
            );
        }

        return $bungalow;
    }

    public function insererReservation(array $reservation): int
    {
        $this->validerDateReservation($reservation);
        $bungalow = $this->validerCapaciteBungalow($reservation);

        $debut = (string) $reservation['arrivee'];
        $fin = (string) $reservation['depart'];
        $bungalowId = (int) $reservation['id_bungalow'];

        $reservationsChevauchantes = $this->reservationModel
            ->getReservationsQuiSeChevauchent($debut, $fin, $bungalowId);

        if (!empty($reservationsChevauchantes)) {
            throw new Exception('Il y a des dates de réservation qui se chevauchent pour ce bungalow.');
        }

        $nbNuits = max(1, (int) Dates::ecartJours($debut, $fin));
        $prixBase = (int) $bungalow['prix_base'];
        $sousTotal = $prixBase * $nbNuits;

        $tauxLongue = $this->remiseModel->getPourcentagePourNuits($nbNuits);
        $remiseAriary = $this->remiseModel->calculerMontantRemise($sousTotal, $tauxLongue);
        $net = max(0, $sousTotal - $remiseAriary);

        $adultes = max(1, (int) ($reservation['adultes'] ?? 1));
        $taxe = 2000 * $adultes * min($nbNuits, 7);
        $verse = (int) min($net, ceil(($net * 0.30) / 1000) * 1000);

        $payload = $reservation + [
            'statut'  => 'CONFIRMEE',
            'net'     => $net,
            'taxe'    => $taxe,
            'verse'   => $verse,
            'cree_le' => date('c'),
        ];

        return $this->reservationModel->saveReservation($payload);
    }
}