<?php

namespace Bungalows\Model;

class PolitiqueRemiseModel extends BaseModel
{
    protected $nomTable = 'politique_remise';

    public function getPolitique()
    {
        $stmt = $this->getDb()->query('SELECT * FROM politique_remise WHERE id = 1');
        return $stmt->fetch();
    }

    public function savePolitiqueRemise(array $politique): int
    {
        $id = (int) ($politique['id'] ?? 1);
        $cumulAutorise = (int) ($politique['cumul_autorise'] ?? 0);
        $departage = (string) ($politique['departage'] ?? 'LONGUE_DUREE');

        $sql = '
            INSERT INTO politique_remise (
                id,
                cumul_autorise,
                departage
            ) VALUES (
                :id,
                :cumul_autorise,
                :departage
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':cumul_autorise' => $cumulAutorise,
            ':departage' => $departage,
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}
