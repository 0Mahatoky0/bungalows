<?php

namespace Bungalows\Model;

class SaisonModel extends BaseModel
{
    protected $nomTable = 'saison';

    public function getSaisonNuit(string $dateNuit): array|false
    {
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateNuit);
        if (!$dt || $dt->format('Y-m-d') !== $dateNuit) {
            return false;
        }

        $mmdd = $dt->format('m-d');

        $sql = '
        SELECT s.*
        FROM jour_saison js
        INNER JOIN saison s ON s.id = js.id_saison
        WHERE (
            (js.debut <= js.fin AND :mmdd BETWEEN js.debut AND js.fin)
            OR
            (js.debut > js.fin AND (:mmdd >= js.debut OR :mmdd <= js.fin))
        )
        ORDER BY s.majoration DESC, s.id ASC
        LIMIT 1
    ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':mmdd' => $mmdd,
        ]);

        $saison = $stmt->fetch();
        if ($saison !== false && $saison !== null) {
            return $saison;
        }

        return $this->getByNom('basse') ?: false;
    }

    public function getByNom(string $nom)
    {
        $stmt = $this->getDb()->prepare('SELECT * FROM saison WHERE nom = :nom');
        $stmt->execute([
            ':nom' => $nom,
        ]);

        return $stmt->fetch();
    }

    public function saveSaison(array $saison): int
    {
        $sql = '
            INSERT INTO saison (
                nom,
                majoration
            ) VALUES (
                :nom,
                :majoration
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':nom' => (string) $saison['nom'],
            ':majoration' => (int) $saison['majoration'],
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}
