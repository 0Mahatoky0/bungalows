INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES
 (1, 'Ylang',  2, 120000),
 (2, 'Vanille', 4, 180000),
 (3, 'Baobab',  6, 250000);

INSERT INTO fermeture (id_bungalow, debut, fin, motif) VALUES
 (2, '2027-03-01', '2027-03-08', 'Réfection de la toiture');

INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2026-03-02', '2026-03-05', 2, 0, 'CONFIRMEE', 360000, 12000, 108000, '2026-02-01'),
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2026-06-10', '2026-06-13', 2, 0, 'CONFIRMEE', 460800, 12000, 139000, '2026-05-01'),
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2027-01-10', '2027-01-14', 2, 0, 'CONFIRMEE', 456000, 16000, 137000, '2026-12-01'),
 (1, 'Rasoa Miora', 'rasoa@exemple.mg', '2027-01-14', '2027-01-16', 2, 0, 'CONFIRMEE', 264000, 8000, 80000, '2026-12-05'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2027-02-02', '2027-02-09', 4, 2, 'CONFIRMEE', 1665000, 56000, 500000, '2026-12-10'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2025-08-05', '2025-08-09', 4, 0, 'CONFIRMEE', 1575000, 32000, 473000, '2025-07-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2025-11-03', '2025-11-06', 4, 2, 'CONFIRMEE', 900000, 24000, 270000, '2025-10-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-02-16', '2026-02-19', 3, 1, 'CONFIRMEE', 712500, 18000, 214000, '2026-01-10'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-05-11', '2026-05-14', 4, 0, 'CONFIRMEE', 855000, 24000, 257000, '2026-04-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-09-07', '2026-09-10', 4, 2, 'CONFIRMEE', 1125000, 24000, 338000, '2026-08-01');


-- 1. Saisons (coefficients en pourcentage, conformes à R5)
INSERT INTO saison (nom, majoration) VALUES
    ('haute',   150),
    ('moyenne', 120),
    ('basse',   100);

-- 2. Plages annuelles (MM-DD, bornes incluses)
INSERT INTO jour_saison (id_saison, debut, fin) VALUES
    -- Haute saison (150 %)
    ((SELECT id FROM saison WHERE nom = 'haute'),   '07-15', '09-15'),
    ((SELECT id FROM saison WHERE nom = 'haute'),   '12-15', '01-05'),

    -- Moyenne saison (120 %)
    ((SELECT id FROM saison WHERE nom = 'moyenne'), '05-01', '07-14'),
    ((SELECT id FROM saison WHERE nom = 'moyenne'), '09-16', '11-30'),

    -- Basse saison (100 %)
    ((SELECT id FROM saison WHERE nom = 'basse'),   '01-06', '04-30'),
    ((SELECT id FROM saison WHERE nom = 'basse'),   '12-01', '12-14');

PRAGMA foreign_keys = ON;

-- 1. Bungalows (Nosy Be, prix_base en Ariary/nuit)
INSERT OR IGNORE INTO bungalow (id, nom, capacite, prix_base) VALUES
    (1, 'Bungalow Ravinala', 2, 120000),
    (2, 'Bungalow Ylang-Ylang', 4, 180000),
    (3, 'Villa Vanille', 6, 280000);

-- 2. Saisons
INSERT OR IGNORE INTO saison (nom, majoration) VALUES
    ('HAUTE',   150),
    ('MOYENNE', 120),
    ('BASSE',   100);

-- 3. Plages annuelles (MM-DD, bornes incluses ; chevauchement d'année géré côté PHP)
INSERT INTO jour_saison (id_saison, debut, fin)
SELECT id, '07-15', '09-15' FROM saison WHERE nom = 'HAUTE'
UNION ALL SELECT id, '12-15', '01-05' FROM saison WHERE nom = 'HAUTE'
UNION ALL SELECT id, '05-01', '07-14' FROM saison WHERE nom = 'MOYENNE'
UNION ALL SELECT id, '09-16', '11-30' FROM saison WHERE nom = 'MOYENNE'
UNION ALL SELECT id, '01-06', '04-30' FROM saison WHERE nom = 'BASSE'
UNION ALL SELECT id, '12-01', '12-14' FROM saison WHERE nom = 'BASSE';

-- 4. Remise longue durée (10 % dès 7 nuits, 15 % dès 14 nuits)
INSERT OR IGNORE INTO remise_longue_duree (nuits_min, pourcentage, priorite) VALUES
    (7,  10, 100),
    (14, 15, 100);

-- 5. Remise fidélité (5 % dès 2 séjours terminés, 8 % dès 5 séjours terminés)
INSERT OR IGNORE INTO remise_fidelite (sejours_min, pourcentage, bloque_si_haute, priorite) VALUES
    (2, 5, 1, 50),
    (5, 8, 1, 50);

-- 6. Taxe de séjour (2 000 Ar / adulte / nuit, 7 premières nuits, enfants exonérés)
INSERT INTO taxe_sejour (montant_par_adulte, nuits_max, exonere_enfants, remisable, actif)
SELECT 2000, 7, 1, 0, 1
WHERE NOT EXISTS (SELECT 1 FROM taxe_sejour WHERE actif = 1);

-- 7. Règle d'acompte (30 % arrondi au millier supérieur, net complet si < 7 jours)
INSERT INTO regle_acompte (pourcentage, arrondi_multiple, delai_jours_complet, actif)
SELECT 30, 1000, 7, 1
WHERE NOT EXISTS (SELECT 1 FROM regle_acompte WHERE actif = 1);

-- 8. Politique globale (non-cumul, départage longue durée à égalité)
INSERT OR IGNORE INTO politique_remise (id, cumul_autorise, departage)
VALUES (1, 0, 'LONGUE_DUREE');

-- 9. Exemple de fermeture (maintenance sur bungalow 2)
INSERT INTO fermeture (id_bungalow, debut, fin, motif)
SELECT 2, '2027-02-10', '2027-02-14', 'Entretien toiture'
WHERE NOT EXISTS (
    SELECT 1 FROM fermeture WHERE id_bungalow = 2 AND debut = '2027-02-10' AND fin = '2027-02-14'
);

-- 10. Exemples de réservations pour tester la fidélité (client@exemple.mg -> 2 séjours terminés)
INSERT INTO reservation (
    id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
    statut, net, taxe, verse, penalite, remboursement, cree_le, annulee_le
)
SELECT 1, 'Rakoto Jean', 'client@exemple.mg', '2026-03-01', '2026-03-04', 2, 0,
       'CONFIRMEE', 360000, 12000, 108000, NULL, NULL, '2026-02-01T10:00:00+03:00', NULL
WHERE NOT EXISTS (
    SELECT 1 FROM reservation WHERE email = 'client@exemple.mg' AND arrivee = '2026-03-01'
);

INSERT INTO reservation (
    id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
    statut, net, taxe, verse, penalite, remboursement, cree_le, annulee_le
)
SELECT 1, 'Rakoto Jean', 'CLIENT@EXEMPLE.MG ', '2026-04-10', '2026-04-13', 2, 1,
       'CONFIRMEE', 360000, 12000, 108000, NULL, NULL, '2026-03-15T10:00:00+03:00', NULL
WHERE NOT EXISTS (
    SELECT 1 FROM reservation WHERE email = 'CLIENT@EXEMPLE.MG ' AND arrivee = '2026-04-10'
);