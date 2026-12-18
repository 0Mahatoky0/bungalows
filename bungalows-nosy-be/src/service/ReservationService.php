<?php 
declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Model\ReservationModel;

class ReservationService {
    private $reservationModel;

    public function __construct() {
        $this->reservationModel = new ReservationModel();
    }

}
