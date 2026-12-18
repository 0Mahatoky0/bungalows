<?php 
declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\ReservationModel;
use Exception;

class ReservationService {
    private $reservationModel;

    public function __construct() {
        $this->reservationModel = new ReservationModel();
    }

    public function validerDateReservation($reservation) {
        $arrivee = $reservation["arrivee"];
        $depart  = $reservation["depart"];

        if(Dates::lire($arrivee) == null || Dates::lire($depart) == null) {
            throw new Exception("Date arriver et depart obligatoire.");
        }
        if(Dates::ecartJours($arrivee,$depart) < 0 ) {
            throw new Exception("Date depart doit etre superieur au date d arrive");
        }
    }
}
