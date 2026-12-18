<?php

namespace Bungalows\Model;

class ReservationModel extends BaseModel
{
    public function getReservationsQuiSeChevauchent($debut, $fin, $bungalowId)
    {
        $stmt = $this->getDb()->prepare('SELECT * FROM reservation WHERE id_bungalow = :bungalowId AND (arrivee < :fin AND depart > :debut)');

        $stmt->execute([
            ':debut' => $debut,
            ':fin' => $fin,
            ':bungalowId' => $bungalowId
        ]);
        return $stmt->fetchAll();
    }
}
