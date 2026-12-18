<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Model\PolitiqueRemiseModel;
use Bungalows\Model\RemiseFideliteModel;
use Bungalows\Model\RemiseLongueDureeModel;

class RemiseService
{
    private RemiseLongueDureeModel $longueDureeModel;
    private RemiseFideliteModel $fideliteModel;
    private PolitiqueRemiseModel $politiqueModel;

    public function __construct(
        ?RemiseLongueDureeModel $longueDureeModel = null,
        ?RemiseFideliteModel $fideliteModel = null,
        ?PolitiqueRemiseModel $politiqueModel = null
    ) {
        $this->longueDureeModel = $longueDureeModel ?? new RemiseLongueDureeModel();
        $this->fideliteModel = $fideliteModel ?? new RemiseFideliteModel();
        $this->politiqueModel = $politiqueModel ?? new PolitiqueRemiseModel();
    }

    /**
     * @return array{
     *   type: string,
     *   pourcentage: int,
     *   montant: int,
     *   taux_longue_duree: int,
     *   taux_fidelite: int,
     *   nb_sejours_termines: int,
     *   fidelite_bloquee_haute_saison: bool
     * }
     */
    public function calculerRemise(
        int $sousTotal,
        int $nbNuits,
        string $email,
        string $dateJour,
        bool $aHauteSaison
    ): array {
        $tauxLongue = $this->longueDureeModel->getPourcentagePourNuits($nbNuits);

        $emailNormalise = $this->normaliserEmail($email);
        $nbTermines = $emailNormalise !== ''
            ? $this->fideliteModel->compterSejoursTermines($emailNormalise, $dateJour)
            : 0;

        $regleFidelite = $this->fideliteModel->getReglePourSejours($nbTermines);
        $bloqueSiHaute = (bool) ($regleFidelite['bloque_si_haute'] ?? true);
        $fideliteBloquee = $aHauteSaison && $bloqueSiHaute;

        $tauxFidelite = $fideliteBloquee
            ? 0
            : (int) ($regleFidelite['pourcentage'] ?? 0);

        $politique = $this->politiqueModel->getPolitique();
        $cumulAutorise = (bool) $politique['cumul_autorise'];
        $departage = $politique['departage'];

        if ($cumulAutorise) {
            $pourcentage = min(100, $tauxLongue + $tauxFidelite);
            $type = $pourcentage > 0 ? 'CUMUL' : 'AUCUNE';
        } else {
            [$type, $pourcentage] = $this->arbitrerSansCumul($tauxLongue, $tauxFidelite, $departage);
        }

        $montant = $this->longueDureeModel->calculerMontantRemise($sousTotal, $pourcentage);

        return [
            'type'                            => $type,
            'pourcentage'                     => $pourcentage,
            'montant'                         => $montant,
            'taux_longue_duree'               => $tauxLongue,
            'taux_fidelite'                   => $tauxFidelite,
            'nb_sejours_termines'             => $nbTermines,
            'fidelite_bloquee_haute_saison' => $fideliteBloquee,
        ];
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function arbitrerSansCumul(int $tauxLongue, int $tauxFidelite, string $departage): array
    {
        if ($tauxLongue === 0 && $tauxFidelite === 0) {
            return ['AUCUNE', 0];
        }
        if ($tauxLongue > $tauxFidelite) {
            return ['LONGUE_DUREE', $tauxLongue];
        }
        if ($tauxFidelite > $tauxLongue) {
            return ['FIDELITE', $tauxFidelite];
        }

        return match ($departage) {
            'FIDELITE' => ['FIDELITE', $tauxFidelite],
            default    => ['LONGUE_DUREE', $tauxLongue],
        };
    }

    private function normaliserEmail(string $email): string
    {
        $trimmed = trim($email);
        if ($trimmed === '') {
            return '';
        }

        return function_exists('mb_strtolower')
            ? mb_strtolower($trimmed, 'UTF-8')
            : strtolower($trimmed);
    }
}