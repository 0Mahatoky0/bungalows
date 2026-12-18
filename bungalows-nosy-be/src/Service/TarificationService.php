<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\SaisonModel;
use DateTimeImmutable;
use Exception;

class TarificationService
{
    private BungalowsModel $bungalowModel;
    private SaisonModel $saisonModel;

    public function __construct(
        ?BungalowsModel $bungalowModel = null,
        ?SaisonModel $saisonModel = null
    ) {
        $this->bungalowModel = $bungalowModel ?? new BungalowsModel();
        $this->saisonModel = $saisonModel ?? new SaisonModel();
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

        return [
            'nb_nuits'   => count($nuits),
            'sous_total' => $sousTotal,
            'detail'     => $detail,
        ];
    }
}