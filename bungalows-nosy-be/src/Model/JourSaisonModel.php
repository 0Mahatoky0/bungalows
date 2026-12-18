<?php

namespace Bungalows\Model;

class JourSaisonModel extends BaseModel
{
    protected $nomTable = 'jour_saison';

    public function getBySaisonId($idSaison): array
    {
        $stmt = $this->getDb()->prepare('SELECT * FROM jour_saison WHERE id_saison = :id_saison ORDER BY debut');
        $stmt->execute([
            ':id_saison' => (int) $idSaison,
        ]);

        return $stmt->fetchAll();
    }

    public function getAllAvecSaison(): array
    {
        $sql = '
            SELECT js.*, s.nom AS nom_saison, s.majoration
            FROM jour_saison js
            JOIN saison s ON s.id = js.id_saison
            ORDER BY js.debut
        ';

        $stmt = $this->getDb()->query($sql);
        return $stmt->fetchAll();
    }

    public function saveJourSaison(array $jourSaison): int
    {
        $sql = '
            INSERT INTO jour_saison (
                id_saison,
                debut,
                fin
            ) VALUES (
                :id_saison,
                :debut,
                :fin
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':id_saison' => (int) $jourSaison['id_saison'],
            ':debut' => (string) $jourSaison['debut'],
            ':fin' => (string) $jourSaison['fin'],
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}
