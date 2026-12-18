# Journal de bord individuel

**Nom et prénom :** RAKOTOARINIA Miharivola Nomena Manou
**Numéro étudiant :** ETU3951
**Binôme avec :** RAKOTONDRAFARA Andrianintsoa Mahatoky (ETU4241)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N°  | Date et heure      | Niveau | Tâche réalisée                 | Hash du commit                             | Jeu d'essai vérifié        | Remarque |
| --- | ------------------ | ------ | ------------------------------ | ------------------------------------------ | -------------------------- | -------- |
| 0   | 18/12 13h30        | 1      | Contrôle de date (R2)          | `e9b5ddf`                                  | Ylan 3/5 : refus           |          |
| 1   | 18/12 13h46        | 1      | Contrôle nombre nuit (R4)      | `85b9267`                                  | Vanille 5/5 : refus        |          |
| 2   | 18/12 13h49        | 1      | Contrôle au moin 1 adulte (R4) | `01b0131`                                  | Test adulte = 0  : refus   |          |
| 3   | 18/12<br>15h16     | 2      | Remise de longue duree (R8)    | `352c328d3bde1a5a3e9952d6476831da6c8fd5e2` |                            |          |
| 4   | 18/12<br>15h37     | 2      | R8 -> R12                      | `3cd96365bb5382df5861280368ce75804a1bef8c` |                            |          |
| 5   | 18/12<br>15h54<br> | 2      | Faire afficher le devis        | `7e3f6b813601169878987a40ec7646241f1313b9` | Test avec des donees perso |          |
| 6   | 18/12<br>16h30     | 3      | R13 -> R15                     | `a7007bc130bbd9b48012c1e228bc072513818cad` | Test perso                 |          |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| ------ | --------- | ------------------------ | ------------------- |
| 1      |           |                          |                     |
| 2      |           |                          |                     |
| 3      |           |                          |                     |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash      |
| ------ | ------------- | --------- |
| 1      | `niveau-1`    | `febba01` |
| 2      | `niveau-2`    | `5b17de6` |
| 3      | `niveau-3`    |           |
