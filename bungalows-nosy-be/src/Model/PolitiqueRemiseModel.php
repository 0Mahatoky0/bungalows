<?php

declare(strict_types=1);

namespace Bungalows\Model;

use PDO;

class PolitiqueRemiseModel extends BaseModel
{
    /**
     * @return array{cumul_autorise: int, departage: string}
     */
    public function getPolitique(): array
    {
        $stmt = $this->getDb()->query(
            'SELECT cumul_autorise, departage
             FROM politique_remise
             WHERE id = 1'
        );
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

        if (!is_array($row)) {
            return [
                'cumul_autorise' => 0,
                'departage'      => 'LONGUE_DUREE',
            ];
        }

        return [
            'cumul_autorise' => (int) ($row['cumul_autorise'] ?? 0),
            'departage'      => (string) ($row['departage'] ?? 'LONGUE_DUREE'),
        ];
    }
}