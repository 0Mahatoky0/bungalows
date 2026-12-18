<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\PolitiqueRemiseModel;
use Bungalows\Model\RemiseFideliteModel;
use Bungalows\Model\RemiseLongueDureeModel;
use Bungalows\Model\SaisonModel;
use DateTimeImmutable;
use Exception;

class TarificationService
{
    private BungalowsModel $bungalowModel;
    private SaisonModel $saisonModel;
    private RemiseLongueDureeModel $longueDureeModel;
    private RemiseFideliteModel $fideliteModel;
    private PolitiqueRemiseModel $politiqueModel;

    public function __construct(
        ?BungalowsModel $bungalowModel = null,
        ?SaisonModel $saisonModel = null,
        ?RemiseLongueDureeModel $longueDureeModel = null,
        ?RemiseFideliteModel $fideliteModel = null,
        ?PolitiqueRemiseModel $politiqueModel = null
    ) {
        $this->bungalowModel = $bungalowModel ?? new BungalowsModel();
        $this->saisonModel = $saisonModel ?? new SaisonModel();
        $this->longueDureeModel = $longueDureeModel ?? new RemiseLongueDureeModel();
        $this->fideliteModel = $fideliteModel ?? new RemiseFideliteModel();
        $this->politiqueModel = $politiqueModel ?? new PolitiqueRemiseModel();
    }

    public function calculerTarifReservation(
        array $reservation,
        ?string $dateJour = null,
        ?array $bungalow = null
    ): array {
        $bungalow ??= $this->bungalowModel->getById((int) $reservation['id_bungalow']);
        if (!$bungalow) {
            throw new Exception('Bungalow introuvable');
        }

        $prixBase = (int) $bungalow['prix_base'];
        $nuits = Dates::nuits((string) $reservation['arrivee'], (string) $reservation['depart']);

        $detail = [];
        $sousTotal = 0;
        $aHauteSaison = false;

        foreach ($nuits as $nuit) {
            $saison = $this->saisonModel->getSaisonNuit($nuit);
            $saisonPct = is_array($saison) && isset($saison['majoration'])
                ? (int) $saison['majoration']
                : 100;
            $saisonNom = is_array($saison) && isset($saison['nom'])
                ? (string) $saison['nom']
                : 'basse';

            if ($saisonNom === 'haute' || $saisonPct >= 150) {
                $aHauteSaison = true;
            }

            $jourSemaine = (int) (new DateTimeImmutable($nuit))->format('N'); // 5 = ven, 6 = sam
            $weekendPct = ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;

            $brut = $prixBase * $saisonPct * $weekendPct;
            $prixNuit = intdiv($brut + 5000, 10000);

            $sousTotal += $prixNuit;
            $detail[] = [
                'nuit'          => $nuit,
                'saison'        => $saisonNom,
                'saison_pct'    => $saisonPct,
                'weekend_pct'   => $weekendPct,
                'prix_unitaire' => $prixNuit,
            ];
        }

        $nbNuits = count($nuits);
        $dateReference = $this->resoudreDateJour($reservation, $dateJour);
        $remise = $this->calculerRemise(
            $sousTotal,
            $nbNuits,
            (string) ($reservation['email'] ?? ''),
            $dateReference,
            $aHauteSaison
        );
        $net = max(0, $sousTotal - $remise['montant']);

        return [
            'nb_nuits'       => $nbNuits,
            'sous_total'     => $sousTotal,
            'a_haute_saison' => $aHauteSaison,
            'remise'         => $remise,
            'net'            => $net,
            'detail'         => $detail,
        ];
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

    private function resoudreDateJour(array $reservation, ?string $dateJour): string
    {
        if ($dateJour !== null && $dateJour !== '') {
            return $dateJour;
        }
        if (isset($reservation['jour']) && $reservation['jour'] !== '') {
            return (string) $reservation['jour'];
        }

        return date('Y-m-d');
    }
}