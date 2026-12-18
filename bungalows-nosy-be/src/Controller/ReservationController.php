<?php

namespace Bungalows\Controller;

use Bungalows\Service;
use Flight;

class ReservationController {
    private $reservationService;

    public function __construct()
    {
        $this->reservationService = new Service\ReservationService();
    }

    public function creerDevis()
    {
        try {
            $this->reservationService->insererReservation(Flight::request()->data->getData());
            echo "Réservation insérée avec succès.";
        } catch (\Exception $e) {
            echo "Erreur lors de l'insertion de la réservation : " . $e->getMessage();
        }
    }

}