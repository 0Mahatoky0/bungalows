<?php

declare(strict_types=1);

namespace Bungalows\Model;

class RegleSejourMinimalModel extends BaseModel
{
    protected $nomTable = 'regle_sejour_minimal';

    /** @return array<int, array<string, mixed>> */
    public function getActivesOrdonnees(): array
    {
        $sql = '
            SELECT *
            FROM regle_sejour_minimal
            WHERE actif = 1
            ORDER BY priorite ASC, nuits_min DESC, id ASC
        ';

        $stmt = $this->getDb()->query($sql);
        $rows = $stmt ? $stmt->fetchAll() : [];

        return is_array($rows) ? $rows : [];
    }

    public function getByCode(string $code): array|false
    {
        $stmt = $this->getDb()->prepare(
            'SELECT * FROM regle_sejour_minimal WHERE code = :code LIMIT 1'
        );
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : false;
    }
}