<?php

declare(strict_types=1);

namespace Bungalows\Model;

use PDO;

class RemiseFideliteModel extends BaseModel
{
    public function compterSejoursTermines(string $emailNormalise, string $dateJour): int
    {
        $stmt = $this->getDb()->prepare(
            "SELECT COUNT(*)
             FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND lower(trim(email)) = :email"
        );
        $stmt->execute([
            ':jour'  => $dateJour,
            ':email' => $emailNormalise,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{pourcentage: int, bloque_si_haute: int, priorite: int}|null
     */
    public function getReglePourSejours(int $nbTermines): ?array
    {
        if ($nbTermines <= 0) {
            return null;
        }

        $stmt = $this->getDb()->prepare(
            'SELECT pourcentage, bloque_si_haute, priorite
             FROM remise_fidelite
             WHERE sejours_min <= :nb_termines
             ORDER BY sejours_min DESC, pourcentage DESC
             LIMIT 1'
        );
        $stmt->execute([':nb_termines' => $nbTermines]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }
}