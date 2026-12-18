<?php

namespace Bungalows\Model;

use Bungalows\Base;
use PDO;
use RuntimeException;

class BaseModel
{
    private $db;
    protected $nomTable;

    public function getDb()
    {
        return $this->db;
    }

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Base::ouvrir();
    }

    private function verifierNomTable(): void
    {
        if (empty($this->nomTable)) {
            throw new RuntimeException('Le nom de la table ($nomTable) doit être défini.');
        }
    }

    /**
     * Retourne toutes les lignes de la table sous forme de tableau associatif.
     */
    public function findAll(): array
    {
        $this->verifierNomTable();

        $stmt = $this->getDb()->query('SELECT * FROM ' . $this->nomTable);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne une ligne par son identifiant, ou false si introuvable.
     */
    public function getById($id)
    {
        $this->verifierNomTable();

        $stmt = $this->getDb()->prepare('SELECT * FROM ' . $this->nomTable . ' WHERE id = :id');
        $stmt->execute([
            ':id' => $id,
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}