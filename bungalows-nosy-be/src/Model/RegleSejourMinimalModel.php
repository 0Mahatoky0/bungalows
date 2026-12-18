<?php

declare(strict_types=1);

namespace Bungalows\Model;

use PDO;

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
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        return is_array($rows) ? $rows : [];
    }

    public function getByCode(string $code): array|false
    {
        $stmt = $this->getDb()->prepare(
            'SELECT * FROM regle_sejour_minimal WHERE code = :code LIMIT 1'
        );
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : false;
    }

    public function saveRegle(array $regle): int
    {
        $sql = '
            INSERT INTO regle_sejour_minimal (
                code,
                nuits_min,
                priorite,
                debut_mmdd,
                fin_mmdd,
                saison_cible,
                actif
            ) VALUES (
                :code,
                :nuits_min,
                :priorite,
                :debut_mmdd,
                :fin_mmdd,
                :saison_cible,
                :actif
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':code'         => (string) $regle['code'],
            ':nuits_min'    => (int) $regle['nuits_min'],
            ':priorite'     => (int) ($regle['priorite'] ?? 100),
            ':debut_mmdd'   => isset($regle['debut_mmdd']) && $regle['debut_mmdd'] !== '' ? (string) $regle['debut_mmdd'] : null,
            ':fin_mmdd'     => isset($regle['fin_mmdd']) && $regle['fin_mmdd'] !== '' ? (string) $regle['fin_mmdd'] : null,
            ':saison_cible' => isset($regle['saison_cible']) && $regle['saison_cible'] !== '' ? (string) $regle['saison_cible'] : null,
            ':actif'        => (int) ($regle['actif'] ?? 1),
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}