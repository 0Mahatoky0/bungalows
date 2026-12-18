# Notes du binôme

**Binôme :** Mahatoky RAKOTONDRAFARA (A) et Manou RAKOTOARINIA (B)
**Groupe / classe :** A

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1, R3 | R2, R4 |
| 2 | R5 → R7 | R8 → R12 |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Utilisation de l'architecture **MVC** avec **Flight PHP** et l'autoloader **PSR-4** (`Bungalows\` dans `src/`). Les routes dans `public/index.php` restent courtes et délèguent toute la logique métier aux services et modèles :

- `src/Base.php` : connexion SQLite (avec `PRAGMA foreign_keys = ON`).
- `src/Dates.php` : utilitaires de manipulation et validation des dates au format `AAAA-MM-JJ` (lecture, écart en jours, ajout, liste des nuits).
- `src/Model/BungalowsModel.php` : accès aux données des bungalows (lecture par identifiant, liste, capacité, prix de base).
- `src/Model/FermetureModel.php` : recherche des périodes de fermeture chevauchant un séjour demandé.
- `src/Model/ReservationModel.php` : requêtes de chevauchement (en ignorant éventuellement un ID), comptage des séjours terminés pour la fidélité, insertion et mise à jour logique (`ANNULEE`).
- `src/Service/ReservationService.php` : orchestration des validations (dates, durée, capacité, adultes), vérification de disponibilité, transaction sécurisée (`BEGIN IMMEDIATE` / `COMMIT` / `ROLLBACK`) et annulation.
- `src/Service/TarificationService.php` : calcul des prix nuit par nuit (saison, week-end), séjour minimal, remises (longue durée / fidélité sans cumul), taxe de séjour et acompte en entiers (ariary).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Date inexistante (`2027-02-30`) ou format invalide (`2027-2-5`) | Refus seul affiché sans cumuler les erreurs de capacité ou de durée ; validation stricte via `Dates::lire()`. | Requête `curl` sur `POST /devis` |
| 2 | R1 / R4 | `depart == arrivee`, `depart < arrivee`, ou durée supérieure à 30 nuits | Refus explicite ; `duree > 30` est cumulable avec les erreurs d'adultes et de capacité. | Jeux d'essai niveau 1 (`10/02 → 10/02`, `10/02 → 13/03`) |
| 3 | R2 | Départ le jour J et arrivée le jour J, ou limite exacte d'une fermeture (`[01/03, 08/03)`) | Aucun chevauchement grâce aux bornes strictes `debut < fin_existante AND fin > debut_existante` (seules les réservations `CONFIRMEE` comptent). | `Ylang 16 → 18/01`, `Vanille 27/02 → 01/03` et `08 → 10/03` |
| 4 | R3 | Nombre d'enfants impair (ex. 2 adultes + 5 enfants) | Calcul entier `intdiv(enfants + 1, 2)` (ou arrondi supérieur), soit `2 + 3 = 5` places : refus si supérieur à la capacité. | Jeu d'essai niveau 1 (`Vanille`, 2 adultes / 5 enfants) |
| 5 | R5 / R7 | Intervalles saisonniers ou de séjour minimal traversant le Nouvel An (`12-15 → 01-05`, `12-24 → 01-01`) | Gestion explicite du franchissement d'année quand `debut_mmdd > fin_mmdd` (`mmdd >= debut OR mmdd <= fin`). | Exemples E et H du niveau 2 (`28/12/2027 → 03/01/2028`) |
| 6 | R9 / R10 | Client fidèle (`faly@exemple.mg`) en séjour long (7 ou 14 nuits) vs en haute saison | Pas de cumul (la remise la plus forte est retenue, longue durée en cas d'égalité) ; remise de fidélité désactivée dès qu'une nuit est en haute saison. | Exemples C, D et E du niveau 2 |
| 7 | R12 | Arrivée dans moins de 7 jours à la date du jour simulée | Exigence du net entier comme acompte (sinon 30 % arrondis au millier supérieur sans dépasser le net). | Exemple G (`2027-02-26`, arrivée le `2027-03-01`) |
| 8 | R13 / R14 | Annulation exactement sur un seuil (`14j`, `7j`, `5j` hors saison ; `28j`, `13j`, `4j`, `3j` haute saison) | Doublement des seuils basé **uniquement** sur la nuit d'arrivée (coefficient 150 %), pas sur le reste du séjour. | Jeux d'essai annulation niveau 3 |
| 9 | R15 | Deux réservations simultanées sur le même bungalow | Vérification et `INSERT` exécutés dans la même transaction `BEGIN IMMEDIATE` avec `COMMIT`/`ROLLBACK` sur toute sortie/exception. | Script `concurrence.php` (2 connexions PDO) |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 (14 à 27 en haute saison) | 30 % | 30 % |
| 2 à 6 (4 à 13 en haute saison) | 70 % | 70 % |
| 0 ou 1, ou arrivée dépassée (0 à 3 en haute saison) | 100 % | 100 % |

## Réponses aux questions

1. **Condition unique de chevauchement (Q1) :**
   Deux périodes `[arrivee1, depart1)` et `[arrivee2, depart2)` se chevauchent si et seulement si :
   `arrivee1 < depart2 AND depart1 > arrivee2`
   (bornes strictes `<` et `>`, car le jour du départ n'est pas une nuit).

2. **Pourquoi accepter une arrivée le jour d'un départ (Q2) :**
   Parce qu'une nuit désigne le soir où le client dort dans le bungalow. Le matin du départ, le client libère les lieux (ex. départ à 10h) et l'équipe de ménage prépare le bungalow pour le client suivant qui arrive l'après-midi (ex. arrivée à 14h). Refuser ce cas ferait perdre une nuit facturable entre chaque séjour.

3. **Différence entre « non cumulable » (R10) et « non applicable » (R9) (Q3) :**
   - **Non applicable (R9)** : la remise de fidélité n'est pas éligible du tout (en haute saison, elle vaut 0 % et ne participe même pas à la comparaison).
   - **Non cumulable (R10)** : la remise de fidélité existe bien et est calculée, mais on ne l'additionne pas à la remise de longue durée ; on compare les deux et on garde uniquement la plus avantageuse (ex. dans le cas C, 10 % longue durée > 8 % fidélité, donc seule la remise de 10 % est appliquée).

4. **Pourquoi la taxe est de 28 000 Ar pour 14 nuits dans l'exemple F (Q4) :**
   D'après R11, la taxe de séjour est de 2 000 Ar par adulte et par nuit, mais **plafonnée aux 7 premières nuits**. Pour 2 adultes sur 14 nuits : `2 × 7 × 2 000 = 28 000 Ar`.

5. **Pourquoi une arrivée le 14 juillet et une arrivée le 15 juillet annulées 13 jours avant ont des pénalités différentes (Q5) :**
   Selon R14, seule la **nuit d'arrivée** détermine si les seuils d'annulation sont doublés. Le 14 juillet est en saison moyenne (120 %), donc 13 jours avant tombe dans le palier `7 à 13 jours` (**30 %**). Le 15 juillet est en haute saison (150 %), donc les seuils sont doublés : 13 jours avant tombe dans le palier `4 à 13 jours` (**70 %**).

6. **Pourquoi un `DELETE` serait une erreur pour la gérante (Q6) :**
   Une suppression physique ferait perdre des informations comptables et métier indispensables, notamment :
   - l'historique financier de la réservation (somme `verse` initialement, `penalite` retenue et `remboursement` dû) ;
   - la traçabilité de l'annulation (`annulee_le`, client, dates annulées) utile pour la comptabilité et les litiges.

7. **Séquence de concurrence et rôle de `BEGIN IMMEDIATE` (Q7) :**
   Sans verrou, deux clients A et B exécutent :
   - `A` vérifie la disponibilité → libre ;
   - `B` vérifie la disponibilité → libre (A n'a pas encore inséré) ;
   - `A` fait `INSERT` → OK ;
   - `B` fait `INSERT` → double réservation !
   Avec `BEGIN IMMEDIATE`, SQLite pose immédiatement un verrou d'écriture dès le début de la transaction de `A`. La transaction de `B` doit attendre (ou échoue avec `BUSY`) jusqu'au `COMMIT` ou `ROLLBACK` de `A`. Quand `B` vérifie enfin la disponibilité, la réservation de `A` est déjà enregistrée et `B` est refusé.

## Bogue le plus instructif

- **Symptôme :** L'application fonctionnait correctement sur un poste, mais plantait avec une erreur `Class "Bungalows\Service\..." not found` (ou modèle introuvable) après `git pull` sous Linux.
- **Cause :** L'autoloader **PSR-4** de Composer est strictement **sensible à la casse** sous Linux (système de fichiers case-sensitive) : un écart de majuscule/minuscule entre le nom du dossier/fichier (ex. `src/model/` ou `reservationService.php`) et le `namespace` / nom de classe déclaré dans le code empêche le chargement automatique.
- **Correction :** Harmonisation stricte de la casse des dossiers (`src/Model/`, `src/Service/`), des noms de fichiers et des déclarations `namespace` / `use` pour correspondre exactement à la convention PSR-4 (`Bungalows\`), puis régénération de l'autoloader via `composer dump-autoload`.