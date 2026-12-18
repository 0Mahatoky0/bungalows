<?php

namespace Bungalows\Model;

class RemiseFideliteModel extends BaseModel
{
    protected $nomTable = 'remise_fidelite';

    public function getRemisePourSejours(int $sejours)
    {
        $stmt = $this->getDb()->prepare(
            'SELECT * FROM remise_fidelite WHERE sejours_min <= :sejours ORDER BY sejours_min DESC LIMIT 1'
        );
        $stmt->execute([
            ':sejours' => $sejours,
        ]);

        return $stmt->fetch();
    }

    public function saveRemiseFidelite(array $remise): int
    {
        $bloqueSiHaute = (int) ($remise['bloque_si_haute'] ?? 1);
        $priorite = (int) ($remise['priorite'] ?? 50);

        $sql = '
            INSERT INTO remise_fidelite (
                sejours_min,
                pourcentage,
                bloque_si_haute,
                priorite
            ) VALUES (
                :sejours_min,
                :pourcentage,
                :bloque_si_haute,
                :priorite
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':sejours_min' => (int) $remise['sejours_min'],
            ':pourcentage' => (int) $remise['pourcentage'],
            ':bloque_si_haute' => $bloqueSiHaute,
            ':priorite' => $priorite,
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}
