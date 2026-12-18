<?php 
declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Model\ReservationModel;

class ReservationService {
    private $reservationModel;

    public function __construct() {
        $this->reservationModel = new ReservationModel();
    }

    public function insererReservation($reservation) {
        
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
