---
title: "TP Flight PHP : Bungalows de Nosy Be"
subtitle: "Projet de départ à modifier, en binôme"
---

# 1. Présentation

Vous recevez un **projet de départ** : le simulateur de réservation d'un petit hôtel de bungalows à Nosy Be, réalisé avec **Flight PHP** et **SQLite**. Il démarre et affiche une page : la liste des bungalows, un formulaire de demande de séjour et la liste des réservations existantes. En revanche, **le formulaire ne fait encore rien**.

Mme Voahangy, la gérante, vous demande des **modifications**, réparties en trois niveaux. Vous travaillez en **binôme** et vous **livrez le projet modifié**.

| Niveau | Thème | Travail demandé |
|---|---|---|
| 1 | Disponibilité et validation | Refuser les demandes impossibles ou absurdes |
| 2 | Tarification | Calculer un devis complet |
| 3 | Annulation et réservation sûre | Enregistrer une réservation, gérer les annulations, empêcher les doubles réservations |
| Bonus | Défense en profondeur | Déclencheur SQL, recherche de dates libres |

## 1.1 Contenu du projet de départ

```
public/index.php         routes Flight : seule la page d'accueil existe
app/views/accueil.php    page unique (formulaire, résultat, liste des réservations)
src/Base.php             connexion SQLite
src/Dates.php            petits outils de dates (lire, écart en jours, ajouter, liste des nuits)
schema.sql, seed.sql     tables et données de démonstration
NOTES.md                 notes du binôme, à compléter
journal/modele-journal.md      modèle du journal de bord individuel (hash de commit)
journal/modele-journal-ia.md   modèle du journal d'usage de l'IA individuel
```

**À ajouter par vous** : les routes `POST /devis`, `POST /reserver` et `POST /annuler/@id` dans `public/index.php`, et les classes de votre choix dans `src/` (espace de noms `Bungalows`, chargé automatiquement par Composer). Gardez les routes courtes : les règles de gestion vont dans des classes de `src/`.

La page affiche les variables que la route lui transmet. Elles sont décrites dans le commentaire de la fonction `page()` de `public/index.php` :

- `resultat` : `erreurs` (liste de textes), `lignes` (paires libellé / valeur), `detail` (paires nuit / prix), `reservable` (booléen) ;
- `message` : un texte de confirmation ou d'erreur ;
- `saisie` : les champs du formulaire à réafficher.

## 1.2 Données de démonstration

| Élément | Contenu |
|---|---|
| Bungalows | Ylang (2 places, 120 000 Ar), Vanille (4 places, 180 000 Ar), Baobab (6 places, 250 000 Ar) |
| Fermeture | Vanille : du 1er mars 2027 (inclus) au 8 mars 2027 (exclu), travaux de toiture |
| Rakoto Andrianina (`rakoto@exemple.mg`) | 2 séjours terminés en 2026, et Ylang du 10 au 14 janvier 2027 |
| Rasoa Miora (`rasoa@exemple.mg`) | Ylang du 14 au 16 janvier 2027 |
| Randria Faly (`faly@exemple.mg`) | 5 séjours terminés en 2025 et 2026, et Baobab du 2 au 9 février 2027 |

Pour repartir d'une base neuve : supprimer le fichier `data/bungalows.sqlite`.

## 1.3 Démarrage

```bash
composer install
php -S localhost:8000 -t public    # page : http://localhost:8000
```

Le projet est suivi avec **Git** et hébergé sur un **dépôt public en ligne** (GitHub ou GitLab.com), un dépôt par binôme :

1. une personne du binôme crée le dépôt vide, en visibilité **publique**, sans fichier d'initialisation, et ajoute l'autre comme collaboratrice ou collaborateur avec droit d'écriture ;
2. dans le dossier du projet : `git init`, `git add .`, premier commit `Projet de départ`, puis `git remote add origin <adresse du dépôt>` et `git push -u origin main` ;
3. l'autre personne fait `git clone`, puis chacun travaille avec **son propre compte** et pousse (`git push`) après chaque commit ;
4. vérifiez que le dépôt s'ouvre dans une fenêtre de navigation privée, sans connexion.

Le dépôt étant public, ne publiez aucun mot de passe, aucune clé ni donnée personnelle réelle. Le fichier `.gitignore` fourni exclut déjà `vendor/` et la base SQLite.

## 1.4 Travail en binôme

Répartissez-vous chaque niveau en deux parties indépendantes, puis relisez le code de l'autre avant de passer au niveau suivant.

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

Au niveau 2, B a besoin du prix des nuits écrit par A : convenez ensemble des noms des méthodes avant de commencer.

## 1.5 Journal de bord

Faites au moins **un commit par tâche**, avec un message court en français (« Ajout du contrôle de capacité »). Notez-le dans **votre journal** : date et heure, niveau, tâche, **hash du commit** (7 premiers caractères de `git log --oneline`), jeu d'essai vérifié. Posez une étiquette `niveau-1`, `niveau-2`, `niveau-3` en fin de niveau, et poussez-la (`git push --tags`).

**Un journal par personne.** Chaque membre du binôme copie le modèle `journal/modele-journal.md` sous le nom `journal/journal-ETU` suivi de son numéro d'étudiant (exemple : `journal/journal-ETU1234.md`) et le tient à jour lui-même. Les journaux sont dans le dossier `journal/` **du dépôt public** : ils sont envoyés avec le code, à chaque `git push`. Le hash écrit dans un journal doit correspondre à un commit de son auteur, visible dans l'historique en ligne.

## 1.6 Usage de l'IA

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans votre **journal IA individuel** : copie de `journal/modele-journal-ia.md` sous le nom `journal/journal-ia-ETU` suivi de votre numéro (exemple : `journal/journal-ia-ETU1234.md`). Chaque ligne indique l'outil, la demande, la réponse gardée, modifiée ou rejetée, vos modifications, la vérification et le hash du commit. Vous restez responsables du code livré : chaque membre du binôme doit pouvoir l'expliquer et le modifier en séance.

## 1.7 Conventions

- **Dates** : texte `AAAA-MM-JJ`. Les comparaisons de textes (`<`, `>=`) fonctionnent avec ce format.
- **Une nuit** est désignée par la date du soir. Un séjour du 10 au 12 comporte deux nuits : le 10 et le 11. Le jour du départ n'est pas une nuit.
- **Montants** : entiers, en ariary. Aucun nombre à virgule dans les calculs d'argent. Pour arrondir à l'entier le plus proche (0,5 vers le haut) avec des entiers : `intdiv(valeur * pourcentage + moitié_du_diviseur, diviseur)`.
- **La date du jour est un paramètre** de vos méthodes, jamais lue au milieu des calculs. Le formulaire propose un champ « Date du jour (simulation) » : utilisez-le pour simuler une autre date. Un `date()` caché dans une règle rend les vérifications impossibles.
- **Refus** : chaque refus s'affiche sous forme de texte clair dans la page.
- Données fictives : noms comme Rakoto Andrianina ou Rasoa Miora, adresses en `@exemple.mg`.

---

# 2. Exigences de la gérante

## 2.1 Disponibilité et validité (niveau 1)

| N° | Exigence |
|---|---|
| R1 | Les deux dates sont de **vraies dates** au format `AAAA-MM-JJ` (le 30 février n'existe pas). L'arrivée n'est pas dans le passé (arriver le jour même est permis). Le départ est **strictement après** l'arrivée. |
| R2 | Deux séjours **se chevauchent** s'ils ont **au moins une nuit en commun**. Un départ le jour J et une arrivée le jour J ne se chevauchent pas. Seules les réservations `CONFIRMEE` comptent. Les périodes de fermeture bloquent comme des réservations (mêmes bornes). |
| R3 | **Capacité** : `adultes + enfants/2` (arrondi à l'entier supérieur) ne dépasse pas la capacité du bungalow. Deux enfants (moins de 12 ans) occupent une place. |
| R4 | Un séjour dure **30 nuits au plus**. Il faut **au moins un adulte**. |

## 2.2 Tarification (niveau 2)

| N° | Exigence |
|---|---|
| R5 | **Saison**, selon la date de chaque nuit : <br>• **haute (150 %)** : du 15 juillet au 15 septembre, et du 15 décembre au 5 janvier ; <br>• **moyenne (120 %)** : du 1er mai au 14 juillet, et du 16 septembre au 30 novembre ; <br>• **basse (100 %)** : le reste (6 janvier au 30 avril, 1er au 14 décembre). Bornes incluses. |
| R6 | **Week-end** : les nuits du **vendredi** et du **samedi** sont majorées de 20 %. La majoration se **multiplie** avec la saison. Prix d'une nuit = `base × saison% × week-end% / 10 000`, arrondi à l'ariary le plus proche (0,5 vers le haut). |
| R7 | **Séjour minimal** : **5 nuits** si au moins une nuit tombe entre le 24 décembre et le 1er janvier (inclus). Sinon **3 nuits** si au moins une nuit est de haute saison. Sinon 1 nuit. L'exigence la plus forte s'applique. |
| R8 | **Remise de longue durée** sur le total des nuits : 10 % à partir de 7 nuits, 15 % à partir de 14 nuits. |
| R9 | **Remise de fidélité** : 5 % pour un client ayant au moins 2 séjours terminés, 8 % à partir de 5 séjours terminés. **Elle ne s'applique pas** si au moins une nuit du séjour est de haute saison. Un séjour terminé est une réservation `CONFIRMEE` dont le départ est à la date du jour ou avant. Le courriel identifie le client (majuscules et espaces autour ignorés). |
| R10 | Les remises **ne se cumulent pas** : on applique la plus forte. En cas d'égalité de pourcentage, la remise de longue durée est retenue. Remise en ariary = `sous_total × pourcentage / 100`, arrondie à l'ariary le plus proche (0,5 vers le haut). |
| R11 | **Taxe de séjour** : 2 000 Ar par **adulte** et par nuit, comptée sur les **7 premières nuits** seulement. Les enfants sont exonérés. La taxe n'est jamais remisée et se paie **sur place**. |
| R12 | **Acompte** (payé en ligne) : 30 % du **net** (total des nuits après remise, hors taxe), **arrondi au millier d'ariary supérieur**, sans dépasser le net. Si l'arrivée est dans **moins de 7 jours** (à la date du jour), le **net entier** est exigé. |

Vocabulaire : **sous-total** = somme des prix des nuits ; **net** = sous-total − remise ; **total** = net + taxe.

## 2.3 Annulation et réservation sûre (niveau 3)

| N° | Exigence |
|---|---|
| R13 | **Pénalité d'annulation**, en pourcentage du **net**, selon le nombre de jours entre la date d'annulation et l'arrivée (tableau ci-dessous). Pénalité arrondie à l'ariary le plus proche (0,5 vers le haut). `remboursement = max(0, versé − pénalité)`. `reste dû = max(0, pénalité − versé)`. |
| R14 | **Haute saison** : si la **nuit d'arrivée** est de haute saison (coefficient 150), les seuils de jours sont **doublés** (tableau ci-dessous). Seule la nuit d'arrivée compte, pas le reste du séjour. |
| R15 | La vérification de disponibilité et l'enregistrement se font **dans la même transaction**, verrouillée dès le début. Deux clients simultanés ne peuvent pas obtenir le même bungalow. |

| Jours avant l'arrivée | Arrivée hors haute saison | Arrivée en haute saison |
|---|---|---|
| 14 ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

Les seuils en jours de la colonne « haute saison » sont ceux écrits entre parenthèses dans la première colonne.

## 2.4 Procédure et refus

- Si une date est invalide, **seul** ce refus s'affiche. Les refus sur la durée, l'adulte et la capacité s'affichent ensemble s'ils se cumulent.
- Le séjour minimal (R7) et l'indisponibilité (R2) ne sont contrôlés que si la demande est valide. Les deux refus peuvent alors s'afficher ensemble.
- Une réservation acceptée enregistre le net, la taxe et l'acompte (considéré comme **versé**) dans la table `reservation`.
- Une annulation est une suppression **logique** : la ligne reste, son statut devient `ANNULEE`, et la pénalité, le remboursement et la date d'annulation sont enregistrés. Une réservation annulée ne bloque plus le bungalow.
- Refus d'annulation : réservation inconnue, réservation déjà annulée, date d'annulation égale ou postérieure au départ (séjour terminé).
- Un numéro de bungalow inexistant est refusé.

---

# 3. Niveau 1 : disponibilité et validation

> **Message de Mme Voahangy.** « Mon plus grand cauchemar : louer deux fois le même bungalow. Et je reçois des demandes absurdes : départ avant l'arrivée, six personnes dans un bungalow de deux places… Je veux que le simulateur les refuse. »

## Travail demandé

1. Ajoutez la route `POST /devis`. À ce niveau, elle contrôle la demande (R1, R3, R4) et la disponibilité (R2), puis affiche soit la liste des refus, soit un message « demande acceptable ».
2. Écrivez la logique dans des classes de `src/`. La disponibilité interroge la base avec **une requête SQL** qui compte les lignes en conflit, avec des paramètres liés. N'écrivez pas une boucle PHP sur toutes les réservations.
3. Prévoyez que la disponibilité puisse ignorer une réservation précise : ce sera utile pour modifier un séjour existant.

Avant de coder, complétez ce tableau à la main :

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | non |
| 10 → 14 janvier | 13 → 15 janvier | oui|
| 10 → 20 janvier | 12 → 13 janvier | oui|
| 10 → 12 janvier | 10 → 12 janvier | oui|

**Question 1.** Quelle condition unique, avec deux comparaisons, couvre les quatre cas ? Un dessin de deux segments sur une droite aide beaucoup.

## Jeux d'essai

Réglez la « date du jour (simulation) » sur **2026-12-18**.

| Bungalow | Séjour | Adultes / enfants | Résultat attendu |
|---|---|---|---|
| Ylang | 10 → 13 février 2027 | 2 / 1 | Refus : capacité (2 + 1 = 3 places pour 2) |
| Vanille | 10 → 13 février 2027 | 2 / 4 | Accepté (2 + 2 = 4 places) |
| Vanille | 10 → 13 février 2027 | 2 / 5 | Refus : capacité (2 + 3 = 5 places pour 4) |
| Vanille | 10 → 13 février 2027 | 0 / 1 | Refus : au moins un adulte |
| Vanille | 30 février 2027 → 4 mars 2027 | 2 / 0 | Refus : date invalide (saisie impossible dans le champ date : testez avec une requête `curl`) |
| Vanille | 10 → 10 février 2027 | 2 / 0 | Refus : départ pas après l'arrivée |
| Vanille | 10 février → 13 mars 2027 | 2 / 0 | Refus : plus de 30 nuits |
| Ylang | 10 → 12 décembre 2026 | 2 / 0 | Refus : arrivée dans le passé |
| Ylang | 14 → 16 janvier 2027 | 2 / 0 | Refus : occupé (séjour de Rasoa Miora) |
| Ylang | 13 → 15 janvier 2027 | 2 / 0 | Refus : occupé (une nuit en commun) |
| Ylang | 12 → 16 janvier 2027 | 2 / 0 | Refus : occupé |
| Ylang | 16 → 18 janvier 2027 | 2 / 0 | Accepté (arrivée le jour d'un départ) |
| Vanille | 2 → 4 mars 2027 | 2 / 0 | Refus : occupé (fermeture) |
| Vanille | 27 février → 1er mars 2027 | 2 / 0 | Accepté (départ le jour de la fermeture) |
| Vanille | 8 → 10 mars 2027 | 2 / 0 | Accepté (arrivée le jour de la réouverture) |

**Question 2 (à noter dans `NOTES.md`).** Pourquoi la disponibilité doit-elle accepter une arrivée le jour d'un départ ? Donnez un exemple de la vie réelle.

---

# 4. Niveau 2 : tarification

> **Message de Mme Voahangy.** « Maintenant les prix. Ils changent selon la saison, et le week-end coûte plus cher. Les séjours longs ont une remise, mes clients fidèles aussi, mais je ne veux pas tout cumuler sinon je perds de l'argent. À Noël, personne ne vient pour une nuit. Et je veux un acompte. »

## Travail demandé

1. Complétez la route `POST /devis` : après les contrôles du niveau 1, elle contrôle le séjour minimal (R7) puis calcule le devis (R5, R6, R8 à R12).
2. Le devis affiche : nombre de nuits, sous-total, remise (type et pourcentage), net, taxe de séjour, total et acompte, avec le détail nuit par nuit.
3. Le nombre de séjours terminés du client (R9) se compte en base à partir de son courriel et de la date du jour.

**Ordre de calcul conseillé.** Écrivez-le sur une feuille avant de coder :

```
nuits → prix de chaque nuit → sous-total
      → remise de durée ?  remise de fidélité (sauf haute saison) ? → la plus forte
      → net → taxe → total → acompte
```

## Jeux d'essai

Date du jour simulée : **2026-12-18**, sauf indication. Les clients inconnus (adresse quelconque) n'ont aucun séjour terminé. Deux adultes, sauf indication.

**Prix d'une nuit** (Vanille, 180 000 Ar) : jeudi 4 février 2027 : 180 000 ; vendredi 5 février 2027 : 216 000 ; vendredi 16 juillet 2027 : 324 000.

| | Bungalow, séjour, client | Nuits | Sous-total | Remise | Net | Taxe | Acompte |
|---|---|---|---|---|---|---|---|
| A | Vanille, 4 → 7 février 2027, inconnu | 3 | 612 000 | aucune | 612 000 | 12 000 | 184 000 |
| B | Vanille, 8 → 15 février 2027, inconnu | 7 | 1 332 000 | longue durée 10 % : 133 200 | 1 198 800 | 28 000 | 360 000 |
| C | idem B, `faly@exemple.mg` (8 % possible) | 7 | 1 332 000 | longue durée 10 % : 133 200 | 1 198 800 | 28 000 | 360 000 |
| D | Vanille, 8 → 13 février 2027, `faly@exemple.mg`, 3 adultes + 1 enfant | 5 | 936 000 | fidélité 8 % : 74 880 | 861 120 | 30 000 | 259 000 |
| D2 | Vanille, 8 → 13 février 2027, `rakoto@exemple.mg` | 5 | 936 000 | fidélité 5 % : 46 800 | 889 200 | 20 000 | 267 000 |
| E | Vanille, 13 → 18 juillet 2027, `faly@exemple.mg` | 5 | 1 350 000 | aucune (haute saison) | 1 350 000 | 20 000 | 405 000 |
| F | Baobab, 1er → 15 mars 2027, inconnu | 14 | 3 700 000 | longue durée 15 % : 555 000 | 3 145 000 | 28 000 | 944 000 |
| G | Baobab, 1er → 11 mars 2027, inconnu, **date du jour 2027-02-26** | 10 | 2 600 000 | longue durée 10 % : 260 000 | 2 340 000 | 28 000 | 2 340 000 (net entier, arrivée dans moins de 7 jours) |
| H | Vanille, 28 décembre 2027 → 3 janvier 2028, inconnu, 2 adultes + 2 enfants | 6 | 1 728 000 | aucune | 1 728 000 | 24 000 | 519 000 |

**Séjour minimal** (Vanille, inconnu) : 24 → 27 décembre 2027 : refus (5 nuits minimum) ; 14 → 16 juillet 2027 : refus (3 nuits minimum, la nuit du 15 est de haute saison) ; 20 → 23 décembre 2027 : accepté.

**Question 3.** Dans l'exemple C, la remise de fidélité est écartée. Dans l'exemple E, elle n'existe pas du tout. Expliquez la différence entre « non cumulable » (R10) et « non applicable » (R9).

**Question 4.** Dans l'exemple F, la taxe est de 28 000 Ar pour 14 nuits. Pourquoi ?

---

# 5. Niveau 3 : annulation et réservation sûre

> **Message de Mme Voahangy.** « Les clients annulent, et je veux une règle claire : plus c'est tard, plus ils paient. En haute saison, je suis plus sévère car je ne revends pas le bungalow. Et une dernière chose : samedi, deux clients ont réservé le même bungalow à la même seconde. Plus jamais ça. »

## Travail demandé

1. **Réservation.** Ajoutez la route `POST /reserver`. Elle refait tous les contrôles et le calcul du devis, puis enregistre la réservation avec l'acompte comme somme versée. Le contrôle de disponibilité et l'insertion se font dans **une transaction** démarrée par `BEGIN IMMEDIATE`, terminée par `COMMIT` ou `ROLLBACK` dans **tous** les cas, même en cas d'exception.
2. **Annulation.** Ajoutez la route `POST /annuler/@id` (R13, R14). Avant de coder, construisez dans `NOTES.md` une **table de décision** : une ligne par palier, pour les deux saisons. Elle sert à écrire le code et à choisir vos cas de test.
3. **Preuve de concurrence.** Écrivez un petit script `concurrence.php` qui ouvre **deux connexions** SQLite sur le même fichier et montre : (a) qu'une vérification suivie d'une insertion **sans verrou** laisse passer une double réservation ; (b) que votre méthode de réservation protégée refuse la seconde demande tant que la première est en cours.

## Jeux d'essai : annulation

Pour chaque essai, repartez d'une base neuve (suppression de `data/bungalows.sqlite`). La « date du jour » du formulaire est la **date d'annulation**.

| Réservation | Date d'annulation | Jours avant | Pénalité | Remboursement | Reste dû |
|---|---|---|---|---|---|
| Rakoto (Ylang, 10 → 14 janvier 2027, net 456 000, versé 137 000) | 27 décembre 2026 | 14 | 0 | 137 000 | 0 |
| idem | 3 janvier 2027 | 7 | 30 % : 136 800 | 200 | 0 |
| idem | 5 janvier 2027 | 5 | 70 % : 319 200 | 0 | 182 200 |

Haute saison : créez d'abord une réservation Vanille du 10 au 15 août 2027 pour un client inconnu (date du jour 2026-12-18 : net 1 458 000, taxe 20 000, acompte versé 438 000), puis annulez-la à la date indiquée :

| Date d'annulation | Jours avant | Pénalité | Remboursement | Reste dû |
|---|---|---|---|---|
| 13 juillet 2027 | 28 | 0 | 438 000 | 0 |
| 28 juillet 2027 | 13 | 70 % : 1 020 600 | 0 | 582 600 |
| 6 août 2027 | 4 | 70 % : 1 020 600 | 0 | 582 600 |
| 7 août 2027 | 3 | 100 % : 1 458 000 | 0 | 1 020 000 |

Autres essais :
- Annuler une réservation déjà annulée : refus.
- Annuler à la date du départ ou après : refus (séjour terminé).
- Après une annulation, recréer la **même** réservation : accepté, car la réservation annulée ne bloque plus.
- Réserver deux fois de suite le même séjour : le second est refusé (bungalow occupé).
- Séjours terminés (R9) : un séjour annulé ou futur ne compte pas.

**Question 5.** Une arrivée le 14 juillet 2027 (saison moyenne) et une arrivée le 15 juillet 2027 (haute saison), annulées 13 jours avant, ont des pénalités différentes (30 % et 70 %). Pourquoi ?

**Question 6.** Pourquoi supprimer la ligne (`DELETE`) serait une erreur pour la gérante ? Citez deux informations perdues.

**Question 7.** Entre « vérifier la disponibilité » et « insérer », deux clients peuvent se croiser. Dessinez la séquence d'événements qui produit une double réservation, puis expliquez en quoi `BEGIN IMMEDIATE` l'empêche.

---

# 6. Bonus

## Bonus A : prochaine arrivée libre

Pour un bungalow, un nombre de nuits et une date de début de recherche, trouvez la première date d'arrivée à partir de laquelle ces nuits consécutives sont libres (ou « aucune » dans un horizon d'un an). Ajoutez-la à la page.

## Bonus B : la base se défend elle-même

Écrivez dans un fichier `bonus-declencheur.sql` un **déclencheur** (`TRIGGER`) SQLite qui refuse l'insertion d'une réservation `CONFIRMEE` chevauchant une autre, avec le message `CHEVAUCHEMENT`. Même un `INSERT` écrit à la main ou par un autre programme est alors contrôlé. Montrez-le avec deux `INSERT` directs.

**Question bonus.** Le déclencheur rend-il `BEGIN IMMEDIATE` inutile ? Argumentez.

---

# 7. Livraison

Vous livrez l'**adresse du dépôt public** du binôme. L'enseignant relève l'état du dépôt à la clôture annoncée en séance : seuls les commits **poussés** à ce moment sont pris en compte. Le dépôt contient :

1. le code complet (routes dans `public/index.php`, classes dans `src/`) ;
2. `concurrence.php` ;
3. un journal de bord par personne, `journal/journal-ETU<numéro>.md`, complété (hash de commit, relectures croisées, étiquettes) ;
4. un journal IA par personne, `journal/journal-ia-ETU<numéro>.md`, complété (déclaration, bilan personnel) ;
5. `NOTES.md` complété : répartition, architecture, **au moins 5 cas limites** (exigence, cas, décision, comment vérifié), table de décision de l'annulation, réponses aux questions 1 à 7, un bogue instructif ;
6. des captures d'écran de la page : un devis, un refus, une réservation, une annulation.

---

# Annexe : points de vigilance

| Point | Piège |
|---|---|
| Bornes des périodes | Utiliser `<=` au lieu de `<` rend le départ et l'arrivée du même jour incompatibles. |
| Dates en texte | `2027-2-5` n'est pas une date valide au format demandé. |
| Nuit et date de départ | Le jour du départ n'est **pas** une nuit. |
| Arrondis | Pas de `float` : `0.1 + 0.2` ne vaut pas exactement `0.3`. Les centimes d'ariary n'existent pas. |
| « Au moins une nuit » | R7 et R9 se testent sur **toutes** les nuits, R14 seulement sur la nuit d'arrivée. |
| Date du jour | Passée en paramètre. Un `date('Y-m-d')` dans une règle fausse les vérifications. |
| Transaction | Toute sortie de la méthode (erreur ou succès) doit fermer la transaction. |
