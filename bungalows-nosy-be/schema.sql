PRAGMA foreign_keys = ON;

CREATE TABLE bungalow (
    id        INTEGER PRIMARY KEY,
    nom       TEXT    NOT NULL,
    capacite  INTEGER NOT NULL CHECK (capacite > 0),
    prix_base INTEGER NOT NULL CHECK (prix_base > 0)   -- en ariary, par nuit
);

-- Période de fermeture : nuits de `debut` (inclus) à `fin` (exclu).
-- `fin` est donc le premier jour où une arrivée redevient possible.
CREATE TABLE fermeture (
    id          INTEGER PRIMARY KEY,
    id_bungalow INTEGER NOT NULL REFERENCES bungalow(id),
    debut       TEXT NOT NULL,
    fin         TEXT NOT NULL,
    motif       TEXT,
    CHECK (fin > debut)
);

CREATE TABLE reservation (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    id_bungalow   INTEGER NOT NULL REFERENCES bungalow(id),
    nom_client    TEXT    NOT NULL,
    email         TEXT    NOT NULL,
    arrivee       TEXT    NOT NULL,
    depart        TEXT    NOT NULL,
    adultes       INTEGER NOT NULL CHECK (adultes >= 1),
    enfants       INTEGER NOT NULL DEFAULT 0 CHECK (enfants >= 0),
    statut        TEXT    NOT NULL DEFAULT 'CONFIRMEE' CHECK (statut IN ('CONFIRMEE','ANNULEE')),
    net           INTEGER NOT NULL,          -- nuits après remise (hors taxe)
    taxe          INTEGER NOT NULL,          -- taxe de séjour, payée sur place
    verse         INTEGER NOT NULL,          -- somme déjà versée en ligne
    penalite      INTEGER,                   -- renseignée à l'annulation
    remboursement INTEGER,                   -- renseigné à l'annulation
    cree_le       TEXT    NOT NULL,
    annulee_le    TEXT,
    CHECK (depart > arrivee)
);
CREATE INDEX idx_reservation_bungalow ON reservation(id_bungalow, arrivee, depart);


CREATE TABLE IF NOT EXISTS saison (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom        TEXT    NOT NULL UNIQUE,
    majoration INTEGER NOT NULL CHECK (majoration > 0) 
);

CREATE TABLE IF NOT EXISTS jour_saison (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    id_saison INTEGER NOT NULL,
    debut     TEXT    NOT NULL CHECK (debut GLOB '[0-1][0-9]-[0-3][0-9]'), -- format MM-DD
    fin       TEXT    NOT NULL CHECK (fin   GLOB '[0-1][0-9]-[0-3][0-9]'), -- format MM-DD
    FOREIGN KEY (id_saison) REFERENCES saison (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_jour_saison_id_saison ON jour_saison (id_saison);


CREATE TABLE IF NOT EXISTS remise_longue_duree (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nuits_min   INTEGER NOT NULL UNIQUE CHECK (nuits_min >= 1),
    pourcentage INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    priorite    INTEGER NOT NULL DEFAULT 100
);

CREATE TABLE IF NOT EXISTS remise_fidelite (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    sejours_min      INTEGER NOT NULL UNIQUE CHECK (sejours_min >= 1),
    pourcentage      INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    bloque_si_haute  INTEGER NOT NULL DEFAULT 1 CHECK (bloque_si_haute IN (0, 1)),
    priorite         INTEGER NOT NULL DEFAULT 50
);

CREATE TABLE IF NOT EXISTS taxe_sejour (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    montant_par_adulte  INTEGER NOT NULL CHECK (montant_par_adulte >= 0),
    nuits_max           INTEGER NOT NULL CHECK (nuits_max >= 1),
    exonere_enfants     INTEGER NOT NULL DEFAULT 1 CHECK (exonere_enfants IN (0, 1)),
    remisable           INTEGER NOT NULL DEFAULT 0 CHECK (remisable IN (0, 1)),
    actif               INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE IF NOT EXISTS regle_acompte (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    pourcentage          INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100), 
    arrondi_multiple     INTEGER NOT NULL CHECK (arrondi_multiple >= 1),         
    delai_jours_complet  INTEGER NOT NULL CHECK (delai_jours_complet >= 0),      
    actif                INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE IF NOT EXISTS politique_remise (
    id             INTEGER PRIMARY KEY CHECK (id = 1),
    cumul_autorise INTEGER NOT NULL DEFAULT 0 CHECK (cumul_autorise IN (0, 1)),
    departage      TEXT    NOT NULL DEFAULT 'LONGUE_DUREE'
                           CHECK (departage IN ('LONGUE_DUREE', 'FIDELITE', 'MAX_POURCENTAGE'))
);

CREATE TABLE IF NOT EXISTS regle_sejour_minimal (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    code            TEXT    NOT NULL UNIQUE, -- 'NOEL_NOUVEL_AN', 'HAUTE_SAISON', 'DEFAUT'
    nuits_min       INTEGER NOT NULL CHECK (nuits_min >= 1),
    priorite        INTEGER NOT NULL DEFAULT 100,
    debut_mmdd      TEXT,    -- optionnel, ex. '12-24'
    fin_mmdd        TEXT,    -- optionnel, ex. '01-01'
    saison_cible    TEXT,    -- optionnel, ex. 'haute'
    actif           INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

INSERT OR IGNORE INTO regle_sejour_minimal (code, nuits_min, priorite, debut_mmdd, fin_mmdd, saison_cible, actif) VALUES
    ('NOEL_NOUVEL_AN', 5, 1, '12-24', '01-01', NULL,    1),
    ('HAUTE_SAISON',   3, 2, NULL,    NULL,    'haute', 1),
    ('DEFAUT',         1, 3, NULL,    NULL,    NULL,    1);