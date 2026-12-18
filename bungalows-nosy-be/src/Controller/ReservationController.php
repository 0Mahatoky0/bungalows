<?php
declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Service\ReservationService;
use Flight;
use Throwable;

class ReservationController
{
    private ReservationService $reservationService;

    public function __construct()
    {
        $this->reservationService = new ReservationService();
    }

    public function creerDevis(): void
    {
        $data = (array) Flight::request()->data->getData();

        try {
            $this->reservationService->insererReservation($data);

            \page([
                'saisie' => $data,
                'message' => [
                    'type' => 'ok',
                    'texte' => 'Réservation insérée avec succès.',
                ],
            ]);
        } catch (Throwable $e) {
            \page([
                'saisie' => $data,
                'message' => [
                    'type' => 'erreur',
                    'texte' => 'Erreur lors de l’insertion de la réservation : ' . $e->getMessage(),
                ],
            ]);
        }
    }
}