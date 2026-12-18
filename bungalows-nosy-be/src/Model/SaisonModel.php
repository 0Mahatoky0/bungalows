<?php

namespace Bungalows\Model;

class SaisonModel extends BaseModel
{
    protected $nomTable = 'saison';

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
