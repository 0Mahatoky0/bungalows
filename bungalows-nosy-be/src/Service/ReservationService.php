<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\ReservationModel;
use Exception;

class ReservationService
{
    private $reservationModel;
    private $bungalowModel;

    public function __construct()
    {
        $this->reservationModel = new ReservationModel();
        $this->bungalowModel = new BungalowsModel();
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

    public function validerCapaciteBungalow($reservation) {
        $bungalow = $this->bungalowModel->getById($reservation["id_bungalow"]);

        if($bungalow == null) {
            throw new Exception("Bungalow introuvable");
        }

        //verifier la capacite du bungalow
        $capaciteBungalow = $bungalow["capacite"];
        $nbEnfant = $reservation["enfants"] == null ? 0: (int) $reservation["enfants"] ;
        $nbAdulte = $reservation["enfants"] == null ? 0: (int) $reservation["adultes"] ;
        $nbPersonneTotal = $nbAdulte + ceil($nbEnfant/2);

        if($capaciteBungalow < $nbPersonneTotal) {
            throw new Exception("Le bungalow ne peut pas suporter ce nombre de presonne . : [bungalow :" . $capaciteBungalow  . "  /  nbTotal : " . $nbPersonneTotal);
        }
    }

    public function insererReservation($reservation) {
    
        //valider la date de reservation
        $this->validerDateReservation($reservation);
        $this->validerCapaciteBungalow($reservation);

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
