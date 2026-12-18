<?php
declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Service\ReservationService;
use Flight;
use Throwable;

class ReservationController
{
    private ReservationService $reservationService;

    public function __construct()
    {
        $this->reservationService = new ReservationService();
    }

    public function creerDevis(): void
    {
        [$saisie, $dateJour] = $this->extraireContexteRequete();

        try {
            $evaluation = $this->reservationService->evaluerDevis($saisie, $dateJour);

            if (!empty($evaluation['erreurs'])) {
                \page([
                    'saisie'   => $saisie,
                    'jour'     => $dateJour,
                    'resultat' => [
                        'erreurs'    => $evaluation['erreurs'],
                        'lignes'     => [],
                        'detail'     => [],
                        'reservable' => false,
                    ],
                ]);
                return;
            }

            $tarif = $evaluation['tarif'];
            \page([
                'saisie'   => $saisie,
                'jour'     => $dateJour,
                'resultat' => $this->formaterResultatDevis($tarif),
            ]);
        } catch (Throwable $e) {
            \page([
                'saisie'  => $saisie,
                'jour'    => $dateJour,
                'message' => [
                    'type'  => 'erreur',
                    'texte' => 'Erreur lors du calcul du devis : ' . $e->getMessage(),
                ],
            ]);
        }
    }

    public function reserver(): void
    {
        [$saisie, $dateJour] = $this->extraireContexteRequete();

        try {
            $enregistree = $this->reservationService->enregistrerReservation($saisie, $dateJour);
            $id = (int) ($enregistree['id'] ?? 0);
            $verse = number_format((int) ($enregistree['verse'] ?? 0), 0, ',', ' ');
            $net = number_format((int) ($enregistree['net'] ?? 0), 0, ',', ' ');

            \page([
                'saisie'  => $saisie,
                'jour'    => $dateJour,
                'message' => [
                    'type'  => 'ok',
                    'texte' => sprintf(
                        'Réservation n°%d confirmée (net : %s Ar, acompte versé : %s Ar).',
                        $id,
                        $net,
                        $verse
                    ),
                ],
            ]);
        } catch (Throwable $e) {
            \page([
                'saisie'  => $saisie,
                'jour'    => $dateJour,
                'message' => [
                    'type'  => 'erreur',
                    'texte' => 'Réservation refusée : ' . $e->getMessage(),
                ],
            ]);
        }
    }

    public function annuler(int|string $id): void
    {
        $dateJour = function_exists('jourDuFormulaire')
            ? \jourDuFormulaire()
            : (string) (Flight::request()->data->jour ?: date('Y-m-d'));

        try {
            $idStr = (string) $id;
            if (!ctype_digit($idStr) || (int) $idStr <= 0) {
                throw new \Exception('Réservation introuvable.');
            }

            $resultat = $this->reservationService->annulerReservation((int) $idStr, $dateJour);
            $penalite = number_format($resultat['penalite'], 0, ',', ' ');
            $remboursement = number_format($resultat['remboursement'], 0, ',', ' ');
            $resteDu = number_format($resultat['reste_du'], 0, ',', ' ');

            \page([
                'jour'    => $dateJour,
                'message' => [
                    'type'  => 'ok',
                    'texte' => sprintf(
                        'Réservation n°%d annulée (pénalité %d %% : %s Ar, remboursement : %s Ar, reste dû : %s Ar).',
                        $resultat['id'],
                        $resultat['pourcentage'],
                        $penalite,
                        $remboursement,
                        $resteDu
                    ),
                ],
            ]);
        } catch (Throwable $e) {
            \page([
                'jour'    => $dateJour,
                'message' => [
                    'type'  => 'erreur',
                    'texte' => 'Annulation refusée : ' . $e->getMessage(),
                ],
            ]);
        }
    }

    /**
     * @return array{0: array<string, int|string>, 1: string}
     */
    private function extraireContexteRequete(): array
    {
        $saisie = function_exists('demande')
            ? \demande()
            : $this->extraireDemande((array) Flight::request()->data->getData());
        $dateJour = function_exists('jourDuFormulaire')
            ? \jourDuFormulaire()
            : (string) (Flight::request()->data->jour ?: date('Y-m-d'));

        return [$saisie, $dateJour];
    }

    /**
     * @param array<string, mixed> $tarif
     * @return array{
     *   erreurs: array<int, string>,
     *   lignes: array<int, array{0: string, 1: int|string}>,
     *   detail: array<int, array{0: string, 1: int}>,
     *   reservable: bool
     * }
     */
    private function formaterResultatDevis(array $tarif): array
    {
        $remise = (array) $tarif['remise'];
        $acompteDetail = (array) $tarif['acompte_detail'];

        $lignes = [
            ['Nombre de nuits', (string) $tarif['nb_nuits']],
            ['Sous-total', (int) $tarif['sous_total']],
            $this->ligneRemise($remise),
            ['Net (hors taxe)', (int) $tarif['net']],
            ['Taxe de séjour (sur place)', (int) $tarif['taxe']],
            ['Total', (int) $tarif['total']],
            [$this->libelleAcompte($acompteDetail), (int) $tarif['acompte']],
        ];

        $detail = [];
        foreach ((array) $tarif['detail'] as $ligne) {
            $infos = [strtolower((string) $ligne['saison'])];
            if ((int) $ligne['weekend_pct'] > 100) {
                $infos[] = 'week-end';
            }
            $detail[] = [
                (string) $ligne['nuit'] . ' (' . implode(', ', $infos) . ')',
                (int) $ligne['prix_unitaire'],
            ];
        }

        return [
            'erreurs'    => [],
            'lignes'     => $lignes,
            'detail'     => $detail,
            'reservable' => true,
        ];
    }

    /**
     * @param array<string, mixed> $remise
     * @return array{0: string, 1: int|string}
     */
    private function ligneRemise(array $remise): array
    {
        $pourcentage = (int) ($remise['pourcentage'] ?? 0);
        if ($pourcentage <= 0) {
            $bloqueeHaute = !empty($remise['fidelite_bloquee_haute_saison'])
                && ((int) ($remise['nb_sejours_termines'] ?? 0) >= 2);
            return [
                'Remise',
                $bloqueeHaute ? 'Aucune (fidélité non applicable en haute saison)' : 'Aucune',
            ];
        }

        $typeLabel = match ((string) ($remise['type'] ?? '')) {
            'LONGUE_DUREE' => 'longue durée',
            'FIDELITE'     => 'fidélité',
            'CUMUL'        => 'cumulée',
            default        => strtolower((string) ($remise['type'] ?? '')),
        };

        return [
            sprintf('Remise (%s %d %%)', $typeLabel, $pourcentage),
            (int) ($remise['montant'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $acompteDetail
     */
    private function libelleAcompte(array $acompteDetail): string
    {
        if (!empty($acompteDetail['net_complet'])) {
            return 'Acompte en ligne (100 % — arrivée dans moins de 7 jours)';
        }

        return sprintf('Acompte en ligne (%d %%)', (int) ($acompteDetail['pourcentage'] ?? 30));
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, int|string>
     */
    private function extraireDemande(array $data): array
    {
        return [
            'id_bungalow' => (int) ($data['id_bungalow'] ?? 0),
            'nom_client'  => trim((string) ($data['nom_client'] ?? '')),
            'email'       => trim((string) ($data['email'] ?? '')),
            'arrivee'     => (string) ($data['arrivee'] ?? ''),
            'depart'      => (string) ($data['depart'] ?? ''),
            'adultes'     => (int) ($data['adultes'] ?? 0),
            'enfants'     => (int) ($data['enfants'] ?? 0),
        ];
    }
}