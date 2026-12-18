<?php

namespace Bungalows\Model;

class RegleAcompteModel extends BaseModel
{
    protected $nomTable = 'regle_acompte';

    public function getRegleActive()
    {
        $stmt = $this->getDb()->query('SELECT * FROM regle_acompte WHERE actif = 1 ORDER BY id DESC LIMIT 1');
        return $stmt->fetch();
    }

    public function saveRegleAcompte(array $regle): int
    {
        $actif = (int) ($regle['actif'] ?? 1);

        $sql = '
            INSERT INTO regle_acompte (
                pourcentage,
                arrondi_multiple,
                delai_jours_complet,
                actif
            ) VALUES (
                :pourcentage,
                :arrondi_multiple,
                :delai_jours_complet,
                :actif
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':pourcentage' => (int) $regle['pourcentage'],
            ':arrondi_multiple' => (int) $regle['arrondi_multiple'],
            ':delai_jours_complet' => (int) $regle['delai_jours_complet'],
            ':actif' => $actif,
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}
