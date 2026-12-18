<?php

namespace Bungalows\Controller;

use Bungalows\Service;

class ReservationController {
    private $reservationService;

    public function __construct()
    {
        $this->reservationService = new Service\ReservationService();
    }

}