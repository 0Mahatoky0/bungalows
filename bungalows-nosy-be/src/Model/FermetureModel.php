<?php

namespace Bungalows\Model;

class FermetureModel extends BaseModel
{
    protected $nomTable = 'fermeture';

    public function getFermeturesQuiSeChevauchent($debut, $fin, $bungalowId): array
    {
        $stmt = $this->getDb()->prepare(
            'SELECT * FROM fermeture WHERE id_bungalow = :bungalowId AND (debut < :fin AND fin > :debut)'
        );

        $stmt->execute([
            ':debut' => $debut,
            ':fin' => $fin,
            ':bungalowId' => $bungalowId,
        ]);

        return $stmt->fetchAll();
    }

    public function getByBungalowId($bungalowId): array
    {
        $stmt = $this->getDb()->prepare('SELECT * FROM fermeture WHERE id_bungalow = :id_bungalow ORDER BY debut');
        $stmt->execute([
            ':id_bungalow' => (int) $bungalowId,
        ]);

        return $stmt->fetchAll();
    }

    public function saveFermeture(array $fermeture): int
    {
        $sql = '
            INSERT INTO fermeture (
                id_bungalow,
                debut,
                fin,
                motif
            ) VALUES (
                :id_bungalow,
                :debut,
                :fin,
                :motif
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':id_bungalow' => (int) $fermeture['id_bungalow'],
            ':debut' => (string) $fermeture['debut'],
            ':fin' => (string) $fermeture['fin'],
            ':motif' => isset($fermeture['motif']) ? (string) $fermeture['motif'] : null,
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}
