<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\PolitiqueRemiseModel;
use Bungalows\Model\RegleAcompteModel;
use Bungalows\Model\RegleSejourMinimalModel;
use Bungalows\Model\RemiseFideliteModel;
use Bungalows\Model\RemiseLongueDureeModel;
use Bungalows\Model\SaisonModel;
use Bungalows\Model\TaxeSejourModel;
use Exception;
use PDO;

class TarificationService
{
    private BungalowsModel $bungalowModel;
    private SaisonModel $saisonModel;
    private RemiseLongueDureeModel $longueDureeModel;
    private RemiseFideliteModel $fideliteModel;
    private PolitiqueRemiseModel $politiqueModel;
    private RegleSejourMinimalModel $regleSejourMinimalModel;
    private TaxeSejourModel $taxeSejourModel;
    private RegleAcompteModel $regleAcompteModel;

    public function __construct(
        ?BungalowsModel $bungalowModel = null,
        ?SaisonModel $saisonModel = null,
        ?RemiseLongueDureeModel $longueDureeModel = null,
        ?RemiseFideliteModel $fideliteModel = null,
        ?PolitiqueRemiseModel $politiqueModel = null,
        ?RegleSejourMinimalModel $regleSejourMinimalModel = null,
        ?TaxeSejourModel $taxeSejourModel = null,
        ?RegleAcompteModel $regleAcompteModel = null,
        ?PDO $db = null
    ) {
        $this->bungalowModel = $bungalowModel ?? new BungalowsModel($db);
        $sharedDb = $db ?? $this->bungalowModel->getDb();
        $this->saisonModel = $saisonModel ?? new SaisonModel($sharedDb);
        $this->longueDureeModel = $longueDureeModel ?? new RemiseLongueDureeModel($sharedDb);
        $this->fideliteModel = $fideliteModel ?? new RemiseFideliteModel($sharedDb);
        $this->politiqueModel = $politiqueModel ?? new PolitiqueRemiseModel($sharedDb);
        $this->regleSejourMinimalModel = $regleSejourMinimalModel ?? new RegleSejourMinimalModel($sharedDb);
        $this->taxeSejourModel = $taxeSejourModel ?? new TaxeSejourModel($sharedDb);
        $this->regleAcompteModel = $regleAcompteModel ?? new RegleAcompteModel($sharedDb);
    }

    public function calculerTarifReservation(
        array $reservation,
        ?string $dateJour = null,
        ?array $bungalow = null
    ): array {
        $bungalow ??= $this->bungalowModel->getById((int) ($reservation['id_bungalow'] ?? 0));
        if (!is_array($bungalow)) {
            throw new Exception('Bungalow introuvable.');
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

            if ($this->estHauteSaison($saisonNom, $saisonPct)) {
                $aHauteSaison = true;
            }

            $dt = Dates::lire($nuit);
            $jourSemaine = $dt !== null ? (int) $dt->format('N') : 0; // 5 = ven, 6 = sam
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
        $sejourMinimal = $this->verifierSejourMinimal($detail);

        $remise = $this->calculerRemise(
            $sousTotal,
            $nbNuits,
            (string) ($reservation['email'] ?? ''),
            $dateReference,
            $aHauteSaison
        );
        $net = max(0, $sousTotal - $remise['montant']);

        $adultes = max(0, (int) ($reservation['adultes'] ?? 1));
        $enfants = max(0, (int) ($reservation['enfants'] ?? 0));
        $taxe = $this->calculerTaxeSejour($nbNuits, $adultes, $enfants);
        $total = $net + $taxe;
        $acompteDetail = $this->calculerAcompte($net, (string) $reservation['arrivee'], $dateReference);

        return [
            'nb_nuits'       => $nbNuits,
            'sous_total'     => $sousTotal,
            'a_haute_saison' => $aHauteSaison,
            'remise'         => $remise,
            'net'            => $net,
            'taxe'           => $taxe,
            'total'          => $total,
            'acompte'        => $acompteDetail['montant'],
            'acompte_detail' => $acompteDetail,
            'sejour_minimal' => $sejourMinimal,
            'detail'         => $detail,
        ];
    }

    /**
     * Retourne le séjour minimal requis selon R7 (la plus forte exigence applicable).
     *
     * @param array<int, array<string, mixed>> $detailNuits
     * @return array{nuits_min: int, regle_code: string}
     */
    public function calculerSejourMinimal(array $detailNuits): array
    {
        $regles = $this->regleSejourMinimalModel->getActivesOrdonnees();

        $nuitsMinRetenu = 1;
        $codeRetenu = 'DEFAUT';

        foreach ($regles as $regle) {
            if (!$this->regleSejourEstApplicable($regle, $detailNuits)) {
                continue;
            }

            $nuitsMin = (int) $regle['nuits_min'];
            if ($nuitsMin > $nuitsMinRetenu) {
                $nuitsMinRetenu = $nuitsMin;
                $codeRetenu = (string) $regle['code'];
            }
        }

        return [
            'nuits_min'  => $nuitsMinRetenu,
            'regle_code' => $codeRetenu,
        ];
    }

    /**
     * Vérifie si la durée du séjour respecte R7.
     *
     * @param array<int, array<string, mixed>> $detailNuits
     * @return array{valide: bool, nb_nuits: int, nuits_min: int, regle_code: string, message: ?string}
     */
    public function verifierSejourMinimal(array $detailNuits): array
    {
        $nbNuits = count($detailNuits);
        $calc = $this->calculerSejourMinimal($detailNuits);
        $valide = $nbNuits >= $calc['nuits_min'];

        return [
            'valide'     => $valide,
            'nb_nuits'   => $nbNuits,
            'nuits_min'  => $calc['nuits_min'],
            'regle_code' => $calc['regle_code'],
            'message'    => $valide
                ? null
                : sprintf('Séjour minimal de %d nuits requis pour cette période.', $calc['nuits_min']),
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
     * Calcule la taxe de séjour selon la règle active en base (R11).
     */
    public function calculerTaxeSejour(int $nbNuits, int $adultes, int $enfants = 0): int
    {
        if ($nbNuits <= 0) {
            return 0;
        }

        $regle = $this->taxeSejourModel->getTaxeActive();
        $montantParAdulte = is_array($regle) ? (int) ($regle['montant_par_adulte'] ?? 2000) : 2000;
        $nuitsMax = is_array($regle) ? max(1, (int) ($regle['nuits_max'] ?? 7)) : 7;
        $exonereEnfants = is_array($regle) ? ((int) ($regle['exonere_enfants'] ?? 1) === 1) : true;

        $nuitsTaxees = min($nbNuits, $nuitsMax);
        $personnesTaxees = max(0, $adultes) + ($exonereEnfants ? 0 : max(0, $enfants));

        return $nuitsTaxees * $personnesTaxees * max(0, $montantParAdulte);
    }

    /**
     * Calcule l'acompte exigé en ligne selon la règle active en base (R12).
     *
     * @return array{montant: int, net_complet: bool, pourcentage: int}
     */
    public function calculerAcompte(int $net, string $arrivee, string $dateJour): array
    {
        $regle = $this->regleAcompteModel->getRegleActive();
        $pourcentage = is_array($regle) ? (int) ($regle['pourcentage'] ?? 30) : 30;
        $arrondiMultiple = is_array($regle) ? max(1, (int) ($regle['arrondi_multiple'] ?? 1000)) : 1000;
        $delaiJoursComplet = is_array($regle) ? max(0, (int) ($regle['delai_jours_complet'] ?? 7)) : 7;

        if ($net <= 0) {
            return [
                'montant'     => 0,
                'net_complet' => false,
                'pourcentage' => $pourcentage,
            ];
        }

        $dtArrivee = Dates::lire($arrivee);
        $dtJour = Dates::lire($dateJour);
        if ($dtArrivee !== null && $dtJour !== null && Dates::ecartJours($dateJour, $arrivee) < $delaiJoursComplet) {
            return [
                'montant'     => $net,
                'net_complet' => true,
                'pourcentage' => 100,
            ];
        }

        $diviseur = 100 * $arrondiMultiple;
        $numerateur = $net * max(0, $pourcentage);
        $montant = $numerateur > 0
            ? intdiv($numerateur + $diviseur - 1, $diviseur) * $arrondiMultiple
            : 0;

        return [
            'montant'     => min($net, $montant),
            'net_complet' => false,
            'pourcentage' => $pourcentage,
        ];
    }

    /**
     * @param array<string, mixed> $regle
     * @param array<int, array<string, mixed>> $detailNuits
     */
    private function regleSejourEstApplicable(array $regle, array $detailNuits): bool
    {
        $debut = isset($regle['debut_mmdd']) && $regle['debut_mmdd'] !== '' ? (string) $regle['debut_mmdd'] : null;
        $fin = isset($regle['fin_mmdd']) && $regle['fin_mmdd'] !== '' ? (string) $regle['fin_mmdd'] : null;
        $saisonCible = isset($regle['saison_cible']) && $regle['saison_cible'] !== '' ? (string) $regle['saison_cible'] : null;

        $aPlage = ($debut !== null && $fin !== null);
        $aSaison = ($saisonCible !== null);

        if (!$aPlage && !$aSaison) {
            return true;
        }

        foreach ($detailNuits as $ligne) {
            if ($aPlage && !$this->nuitDansPlage((string) ($ligne['nuit'] ?? ''), $debut, $fin)) {
                continue;
            }
            if ($aSaison && !$this->nuitDansSaison($ligne, $saisonCible)) {
                continue;
            }

            return true;
        }

        return false;
    }

    private function nuitDansPlage(string $nuit, string $debut, string $fin): bool
    {
        $dt = Dates::lire($nuit);
        if ($dt === null) {
            return false;
        }

        $mmdd = $dt->format('m-d');
        return ($debut <= $fin)
            ? ($mmdd >= $debut && $mmdd <= $fin)
            : ($mmdd >= $debut || $mmdd <= $fin);
    }

    /**
     * @param array<string, mixed> $ligne
     */
    private function nuitDansSaison(array $ligne, string $saisonCible): bool
    {
        $saisonNuit = (string) ($ligne['saison'] ?? '');
        $saisonPct = (int) ($ligne['saison_pct'] ?? 100);

        if (strtolower($saisonNuit) === strtolower($saisonCible)) {
            return true;
        }

        return strtolower($saisonCible) === 'haute' && $this->estHauteSaison($saisonNuit, $saisonPct);
    }

    private function estHauteSaison(string $saisonNom, int $saisonPct): bool
    {
        return strtolower($saisonNom) === 'haute' || $saisonPct >= 150;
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
