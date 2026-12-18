# Bungalows de Nosy Be : projet de départ

Projet de départ du TP Flight PHP. Les modifications à faire sont décrites dans `tp-etudiant.md`.

## Démarrage

```bash
composer install
php -S localhost:8000 -t public    # puis ouvrir http://localhost:8000
```

La base SQLite `data/bungalows.sqlite` est créée au premier appel, à partir de `schema.sql` et `seed.sql`.
Pour repartir de zéro : supprimer ce fichier.

## Contenu

| Fichier | Rôle |
|---|---|
| `public/index.php` | Routes Flight : seule la page d'accueil existe |
| `app/views/accueil.php` | Page unique |
| `src/Base.php` | Connexion SQLite |
| `src/Dates.php` | Petits outils de dates |
| `schema.sql`, `seed.sql` | Tables et données de démonstration |
| `NOTES.md` | Notes du binôme, à compléter |
| `journal/modele-journal.md` | Modèle du journal de bord individuel : à copier en `journal/journal-ETU<numéro>.md` |
| `journal/modele-journal-ia.md` | Modèle du journal d'usage de l'IA individuel : à copier en `journal/journal-ia-ETU<numéro>.md` |

## Dépôt public

Le projet est hébergé sur un dépôt public (GitHub ou GitLab.com), un par binôme. Le dossier `journal/` y est envoyé avec le code, un journal par personne : poussez après chaque commit (`git push`), étiquettes comprises (`git push --tags`). La marche à suivre est dans `tp-etudiant.md`, section 1.3.
