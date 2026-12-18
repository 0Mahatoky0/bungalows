<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\RegleSejourMinimalModel;
use Bungalows\Model\SaisonModel;
use Exception;

class TarificationService
{
    private BungalowsModel $bungalowModel;
    private SaisonModel $saisonModel;
    private RegleSejourMinimalModel $regleSejourMinimalModel;

    public function __construct(
        ?BungalowsModel $bungalowModel = null,
        ?SaisonModel $saisonModel = null,
        ?RegleSejourMinimalModel $regleSejourMinimalModel = null
    ) {
        $this->bungalowModel = $bungalowModel ?? new BungalowsModel();
        $this->saisonModel = $saisonModel ?? new SaisonModel();
        $this->regleSejourMinimalModel = $regleSejourMinimalModel ?? new RegleSejourMinimalModel();
    }

    public function calculerTarifReservation(array $reservation): array
    {
        $bungalow = $this->bungalowModel->getById((int) $reservation['id_bungalow']);
        if (!$bungalow) {
            throw new Exception('Bungalow introuvable');
        }

        $prixBase = (int) $bungalow['prix_base'];
        $nuits = Dates::nuits((string) $reservation['arrivee'], (string) $reservation['depart']);

        $detail = [];
        $sousTotal = 0;

        foreach ($nuits as $nuit) {
            $saison = $this->saisonModel->getSaisonNuit($nuit);
            $saisonPct = is_array($saison) && isset($saison['majoration'])
                ? (int) $saison['majoration']
                : 100;
            $saisonNom = is_array($saison) && isset($saison['nom'])
                ? (string) $saison['nom']
                : 'basse';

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

        $sejourMinimal = $this->verifierSejourMinimal($detail);

        return [
            'nb_nuits'       => count($nuits),
            'sous_total'     => $sousTotal,
            'detail'         => $detail,
            'sejour_minimal' => $sejourMinimal,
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

        $aNuitFetes = false;
        $aNuitHauteSaison = false;

        foreach ($detailNuits as $ligne) {
            $nuit = (string) ($ligne['nuit'] ?? '');
            $saison = (string) ($ligne['saison'] ?? '');

            $dt = Dates::lire($nuit);
            if ($dt !== null) {
                $mmdd = $dt->format('m-d');
                if ($mmdd >= '12-24' || $mmdd <= '01-01') {
                    $aNuitFetes = true;
                }
            }

            if ($saison === 'haute') {
                $aNuitHauteSaison = true;
            }
        }

        $nuitsMinRetenu = 1;
        $codeRetenu = 'DEFAUT';

        foreach ($regles as $regle) {
            $code = (string) $regle['code'];
            $nuitsMin = (int) $regle['nuits_min'];
            $saisonCible = $regle['saison_cible'] ?? null;
            $debut = $regle['debut_mmdd'] ?? null;
            $fin = $regle['fin_mmdd'] ?? null;

            $applicable = false;

            if ($debut !== null && $fin !== null) {
                foreach ($detailNuits as $ligne) {
                    $dt = Dates::lire((string) ($ligne['nuit'] ?? ''));
                    if ($dt === null) {
                        continue;
                    }
                    $mmdd = $dt->format('m-d');
                    $dansPlage = ($debut <= $fin)
                        ? ($mmdd >= $debut && $mmdd <= $fin)
                        : ($mmdd >= $debut || $mmdd <= $fin);

                    if ($dansPlage) {
                        $applicable = true;
                        break;
                    }
                }
            } elseif ($saisonCible !== null && $saisonCible === 'haute' && $aNuitHauteSaison) {
                $applicable = true;
            } elseif ($code === 'NOEL_NOUVEL_AN' && $aNuitFetes) {
                $applicable = true;
            } elseif ($code === 'DEFAUT') {
                $applicable = true;
            }

            if ($applicable && $nuitsMin > $nuitsMinRetenu) {
                $nuitsMinRetenu = $nuitsMin;
                $codeRetenu = $code;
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
}