# Journal d'usage de l'IA individuel (exemple rempli)

**Nom et prénom :** RAKOTO Andrianina
**Numéro étudiant :** ETU1
**Binôme avec :** RASOA Miora (ETU2)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h10- | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` : le départ et l'arrivée du même jour étaient refusés | Tableau de l'énoncé : 4 cas sur 4, essai Ylang 14 → 16 janvier | `b73c0d8` |
| 2 | 11h35 | Assistant X, modèle Y | Pourquoi `2027-2-5` est acceptée par ma validation | Gardée | Lecture stricte du format avec `Dates::lire` | Jeu d'essai « départ = arrivée » et essai avec `curl` | `91d2e6c` |
| 3 | 15h05 | Assistant X, modèle Y | Seuils d'annulation en haute saison | Modifiée | Seuil de 14 jours mal placé : refait avec ma table de décision | Annulations du 28 juillet et du 7 août 2027 | `2a6b9c0` |

## Bilan personnel

1. L'IA a proposé `<=` pour le chevauchement. Je l'ai repéré avec le tableau fait à la main avant de coder : le cas « 10 → 14 et 14 → 16 » devait donner « pas de chevauchement ».
2. J'ai compris pourquoi la comparaison de textes `AAAA-MM-JJ` fonctionne pour les dates.
3. R14 : seule la nuit d'arrivée décide de la saison de l'annulation, pas le reste du séjour.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
