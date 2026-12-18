<?php

namespace Bungalows\Model;

class RemiseLongueDureeModel extends BaseModel
{
    protected $nomTable = 'remise_longue_duree';

    public function getRemisePourDuree(int $nuits)
    {
        $stmt = $this->getDb()->prepare(
            'SELECT * FROM remise_longue_duree WHERE nuits_min <= :nuits ORDER BY nuits_min DESC LIMIT 1'
        );
        $stmt->execute([
            ':nuits' => $nuits,
        ]);

        return $stmt->fetch();
    }

    public function saveRemiseLongueDuree(array $remise): int
    {
        $priorite = (int) ($remise['priorite'] ?? 100);

        $sql = '
            INSERT INTO remise_longue_duree (
                nuits_min,
                pourcentage,
                priorite
            ) VALUES (
                :nuits_min,
                :pourcentage,
                :priorite
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':nuits_min' => (int) $remise['nuits_min'],
            ':pourcentage' => (int) $remise['pourcentage'],
            ':priorite' => $priorite,
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}
