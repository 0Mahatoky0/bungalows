<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\ReservationModel;
use Exception;

class ReservationService
{
    private $reservationModel;

    public function __construct()
    {
        $this->reservationModel = new ReservationModel();
    }

    public function validerDateReservation($reservation)
    {
        $arrivee = $reservation["arrivee"];
        $depart  = $reservation["depart"];

        if (Dates::lire($arrivee) == null || Dates::lire($depart) == null) {
            throw new Exception("Date arriver et depart obligatoire.");
        }
        if (Dates::ecartJours($arrivee, $depart) < 0) {
            throw new Exception("Date depart doit etre superieur au date d arrive");
        }
    }

    public function verifierDureeSejour($reservation)
    {
        $arrivee = $reservation["arrivee"];
        $depart  = $reservation["depart"];

        $dureeSejour = Dates::nuits($arrivee, $depart);
        if ($dureeSejour > 30) {
            throw new Exception("La durée du séjour est d'au plus 30 nuits , actuel : " . count($dureeSejour) . " nuits.");
        }

        if ($dureeSejour < 0) {
            throw new Exception("La date fin du sejour devrait etre superieure a la date d'arrivee.");
        }
    }

    public function verifierPresenceAdulte($reservation)
    {
        $adultes = (int) ($reservation['adultes'] ?? 0);
        if ($adultes < 1) {
            throw new Exception("Il doit y avoir au moins un adulte dans la réservation.");
        }
    }

    public function insererReservation($reservation)
    {
        $this->verifierPresenceAdulte($reservation);
        $this->verifierDureeSejour($reservation);
        //valider la date de reservation
        $this->validerDateReservation($reservation);

        $debut = $reservation['arrivee'];
        $fin = $reservation['depart'];
        $bungalowId = $reservation['id_bungalow'];

        $reservationsChevauchantes = $this->reservationModel->getReservationQuiSeChevauchent($debut, $fin, $bungalowId);
        if (!empty($reservationsChevauchantes)) {
            throw new \Exception("Il y a des dates de reservation qui se chevauchent pour ce bungalow.");
        }
        $this->reservationModel->saveReservation($reservation);
    }
}
