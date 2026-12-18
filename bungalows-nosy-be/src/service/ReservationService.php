<?php

declare(strict_types=1);

namespace Bungalows\Service;

use Bungalows\Dates;
use Bungalows\Model\BungalowsModel;
use Bungalows\Model\ReservationModel;
use DateInterval;
use DateImmutable;
use Exception;

class ReservationService
{
    private ReservationModel $reservationModel;
    private BungalowsModel $bungalowModel;
    private RemiseService $remiseService;

    public function __construct(
        ?ReservationModel $reservationModel = null,
        ?BungalowsModel $bungalowModel = null,
        ?RemiseService $remiseService = null
    ) {
        $this->reservationModel = $reservationModel ?? new ReservationModel();
        $this->bungalowModel = $bungalowModel ?? new BungalowsModel();
        $this->remiseService = $remiseService ?? new RemiseService();
    }

    public function validerDateReservation(array $reservation): void
    {
        $arrivee = $reservation['arrivee'] ?? null;
        $depart  = $reservation['depart'] ?? null;

        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            throw new Exception('Date arrivée et départ obligatoires.');
        }

        if (Dates::ecartJours($arrivee, $depart) <= 0) {
            throw new Exception('La date de départ doit être supérieure à la date d’arrivée.');
        }
    }

    public function validerCapaciteBungalow(array $reservation): array
    {
        $bungalow = $this->bungalowModel->getById((int) ($reservation['id_bungalow'] ?? 0));

        if ($bungalow === null) {
            throw new Exception('Bungalow introuvable.');
        }

        $capaciteBungalow = (int) $bungalow['capacite'];
        $nbAdulte = max(0, (int) ($reservation['adultes'] ?? 0));
        $nbEnfant = max(0, (int) ($reservation['enfants'] ?? 0));

        if ($nbAdulte < 1) {
            throw new Exception('Au moins 1 adulte est requis.');
        }

        $nbPersonneTotal = $nbAdulte + (int) ceil($nbEnfant / 2);

        if ($capaciteBungalow < $nbPersonneTotal) {
            throw new Exception(
                "Le bungalow ne peut pas supporter ce nombre de personnes (bungalow : {$capaciteBungalow} / total : {$nbPersonneTotal})."
            );
        }

        return $bungalow;
    }

    public function calculerDevis(array $reservation): array
    {
        $this->validerDateReservation($reservation);
        $bungalow = $this->validerCapaciteBungalow($reservation);

        $debutStr = (string) $reservation['arrivee'];
        $finStr   = (string) $reservation['depart'];
        $idBungalow = (int) $reservation['id_bungalow'];
        $jourStr  = (string) ($reservation['jour'] ?? date('Y-m-d'));

        $arrivee = new DateImmutable($debutStr);
        $depart  = new DateImmutable($finStr);
        $dateJour = DateImmutable::createFromFormat('Y-m-d', $jourStr) ?: new DateImmutable('today');

        $conflits = $this->reservationModel->getReservationQuiSeChevauchent($debutStr, $finStr, $idBungalow);
        if (!empty($conflits)) {
            throw new Exception('Il y a des dates de réservation qui se chevauchent pour ce bungalow.');
        }

        $prixBase = (int) $bungalow['prix_base'];
        $nbNuits = 0;
        $sousTotal = 0;
        $aHauteSaison = false;
        $aNuitFetes = false;
        $detail = [];

        $cursor = $arrivee;
        while ($cursor < $depart) {
            $nbNuits++;
            $md = $cursor->format('m-d');
            [$saison, $saisonPct] = $this->saisonDuJour($md);

            if ($saison === 'HAUTE') {
                $aHauteSaison = true;
            }
            if ($md >= '12-24' || $md <= '01-01') {
                $aNuitFetes = true;
            }

            $jourSemaine = (int) $cursor->format('N'); // 5=ven, 6=sam
            $weekendPct = in_array($jourSemaine, [5, 6], true) ? 120 : 100;

            $prixNuit = (int) floor((($prixBase * $saisonPct * $weekendPct) / 10000) + 0.5);
            $sousTotal += $prixNuit;
            $detail[] = [$cursor->format('Y-m-d') . " ({$saison})", $prixNuit];

            $cursor = $cursor->add(new DateInterval('P1D'));
        }

        $minNuits = $aNuitFetes ? 5 : ($aHauteSaison ? 3 : 1);
        if ($nbNuits < $minNuits) {
            throw new Exception("Séjour minimal de {$minNuits} nuit(s) requis pour cette période.");
        }

        $remise = $this->remiseService->calculerRemise(
            $sousTotal,
            $nbNuits,
            (string) ($reservation['email'] ?? ''),
            $dateJour->format('Y-m-d'),
            $aHauteSaison
        );

        $net = max(0, $sousTotal - $remise['montant']);
        $adultes = (int) $reservation['adultes'];
        $taxe = 2000 * $adultes * min($nbNuits, 7);

        $joursAvantArrivee = (int) $dateJour->diff($arrivee)->format('%r%a');
        if ($joursAvantArrivee < 7) {
            $acompte = $net;
        } else {
            $acompte = min($net, (int) (ceil(($net * 0.30) / 1000) * 1000));
        }

        return [
            'nb_nuits'   => $nbNuits,
            'sous_total' => $sousTotal,
            'remise'     => $remise,
            'net'        => $net,
            'taxe'       => $taxe,
            'acompte'    => $acompte,
            'detail'     => $detail,
        ];
    }

    public function insererReservation(array $reservation): int
    {
        $devis = $this->calculerDevis($reservation);

        $emailNormalise = trim((string) ($reservation['email'] ?? ''));
        if ($emailNormalise !== '') {
            $emailNormalise = function_exists('mb_strtolower')
                ? mb_strtolower($emailNormalise, 'UTF-8')
                : strtolower($emailNormalise);
        }

        $payload = $reservation + [
            'email'   => $emailNormalise,
            'statut'  => 'CONFIRMEE',
            'net'     => $devis['net'],
            'taxe'    => $devis['taxe'],
            'verse'   => $devis['acompte'],
            'cree_le' => date('c'),
        ];

        return $this->reservationModel->saveReservation($payload);
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function saisonDuJour(string $md): array
    {
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return ['HAUTE', 150];
        }
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return ['MOYENNE', 120];
        }
        return ['BASSE', 100];
    }
}