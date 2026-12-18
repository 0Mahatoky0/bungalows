<?php

namespace Bungalows\Model;

class ReservationModel extends BaseModel
{
    protected $nomTable = 'reservation';

    public function getReservationQuiSeChevauchent($debut, $fin, $bungalowId, ?int $ignorerId = null)
    {
        $sql = "SELECT * FROM reservation WHERE id_bungalow = :bungalowId AND statut = 'CONFIRMEE' AND (arrivee < :fin AND depart > :debut)";
        $params = [
            ':debut' => $debut,
            ':fin' => $fin,
            ':bungalowId' => $bungalowId,
        ];

        if ($ignorerId !== null) {
            $sql .= ' AND id != :ignorerId';
            $params[':ignorerId'] = $ignorerId;
        }

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function saveReservation(array $reservation): int
    {
        $adultes = (int) ($reservation['adultes'] ?? 1);
        $enfants = (int) ($reservation['enfants'] ?? 0);
        $statut  = (string) ($reservation['statut'] ?? 'CONFIRMEE');

        $net           = (int) ($reservation['net'] ?? 0);
        $taxe          = (int) ($reservation['taxe'] ?? 0);
        $verse         = (int) ($reservation['verse'] ?? 0);
        $penalite      = isset($reservation['penalite']) ? (int) $reservation['penalite'] : null;
        $remboursement = isset($reservation['remboursement']) ? (int) $reservation['remboursement'] : null;
        $creeLe        = (string) ($reservation['cree_le'] ?? date('c'));
        $annuleeLe     = $reservation['annulee_le'] ?? null;

        $sql = '
        INSERT INTO reservation (
            id_bungalow,
            nom_client,
            email,
            arrivee,
            depart,
            adultes,
            enfants,
            statut,
            net,
            taxe,
            verse,
            penalite,
            remboursement,
            cree_le,
            annulee_le
        ) VALUES (
            :id_bungalow,
            :nom_client,
            :email,
            :arrivee,
            :depart,
            :adultes,
            :enfants,
            :statut,
            :net,
            :taxe,
            :verse,
            :penalite,
            :remboursement,
            :cree_le,
            :annulee_le
        )
    ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':id_bungalow'   => (int) $reservation['id_bungalow'],
            ':nom_client'    => (string) ($reservation['nom_client'] ?? ''),
            ':email'         => (string) ($reservation['email'] ?? ''),
            ':arrivee'       => (string) $reservation['arrivee'],
            ':depart'        => (string) $reservation['depart'],
            ':adultes'       => $adultes,
            ':enfants'       => $enfants,
            ':statut'        => $statut,
            ':net'           => $net,
            ':taxe'          => $taxe,
            ':verse'         => $verse,
            ':penalite'      => $penalite,
            ':remboursement' => $remboursement,
            ':cree_le'       => $creeLe,
            ':annulee_le'    => $annuleeLe,
        ]);

        return (int) $this->getDb()->lastInsertId();
    }

    public function annulerReservation(int $id, int $penalite, int $remboursement, string $annuleeLe): void
    {
        $stmt = $this->getDb()->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE',
                 penalite = :penalite,
                 remboursement = :remboursement,
                 annulee_le = :annulee_le
             WHERE id = :id"
        );
        $stmt->execute([
            ':penalite'      => $penalite,
            ':remboursement' => $remboursement,
            ':annulee_le'    => $annuleeLe,
            ':id'            => $id,
        ]);
    }
}
