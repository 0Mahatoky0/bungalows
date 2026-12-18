<?php

namespace Bungalows\Model;

class TaxeSejourModel extends BaseModel
{
    protected $nomTable = 'taxe_sejour';

    public function getTaxeActive()
    {
        $stmt = $this->getDb()->query('SELECT * FROM taxe_sejour WHERE actif = 1 ORDER BY id DESC LIMIT 1');
        return $stmt->fetch();
    }

    public function saveTaxeSejour(array $taxe): int
    {
        $exonereEnfants = (int) ($taxe['exonere_enfants'] ?? 1);
        $remisable = (int) ($taxe['remisable'] ?? 0);
        $actif = (int) ($taxe['actif'] ?? 1);

        $sql = '
            INSERT INTO taxe_sejour (
                montant_par_adulte,
                nuits_max,
                exonere_enfants,
                remisable,
                actif
            ) VALUES (
                :montant_par_adulte,
                :nuits_max,
                :exonere_enfants,
                :remisable,
                :actif
            )
        ';

        $stmt = $this->getDb()->prepare($sql);
        $stmt->execute([
            ':montant_par_adulte' => (int) $taxe['montant_par_adulte'],
            ':nuits_max' => (int) $taxe['nuits_max'],
            ':exonere_enfants' => $exonereEnfants,
            ':remisable' => $remisable,
            ':actif' => $actif,
        ]);

        return (int) $this->getDb()->lastInsertId();
    }
}
