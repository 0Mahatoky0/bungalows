<?php

declare(strict_types=1);

namespace Bungalows\Model;

use PDO;

class RemiseLongueDureeModel extends BaseModel
{
    public function getPourcentagePourNuits(int $nbNuits): int
    {
        if ($nbNuits <= 0) {
            return 0;
        }

        $stmt = $this->getDb()->prepare(
            'SELECT pourcentage
             FROM remise_longue_duree
             WHERE nuits_min <= :nb_nuits
             ORDER BY nuits_min DESC, pourcentage DESC
             LIMIT 1'
        );
        $stmt->execute([':nb_nuits' => $nbNuits]);
        $taux = $stmt->fetchColumn();

        return $taux !== false ? (int) $taux : 0;
    }

    public function calculerMontantRemise(int $sousTotal, int $pourcentage): int
    {
        if ($sousTotal <= 0 || $pourcentage <= 0) {
            return 0;
        }

        return (int) floor(($sousTotal * $pourcentage / 100) + 0.5);
    }

    public function resoudreRemise(int $nbNuits, int $sousTotal): array
    {
        $pourcentage = $this->getPourcentagePourNuits($nbNuits);
        $montant = $this->calculerMontantRemise($sousTotal, $pourcentage);

        return [
            'pourcentage' => $pourcentage,
            'montant'     => $montant,
        ];
    }
}
