# Projet Stars

[![CI](https://github.com/antoinegreuzard/projet-stars/actions/workflows/ci.yml/badge.svg)](https://github.com/antoinegreuzard/projet-stars/actions/workflows/ci.yml)

Un annuaire de stars avec sa rédaction : un site public pour chercher un profil, un espace où les contributeurs écrivent et où les éditeurs publient, et une API REST documentée.

Laravel 13, Inertia 3, Vue 3, TypeScript et Tailwind CSS 4. Les stars présentées sont fictives, sauf l'auteur du projet.

**[Essayer la démo](https://stars.antoinegreuzard.fr)**, avec un compte contributeur ou éditeur en un clic. Le premier chargement peut prendre une minute.

![Le catalogue public, avec la recherche et les filtres par catégorie](docs/catalogue.png)

## Fonctionnalités

- **Catalogue public** : recherche par nom ou dans les biographies, filtre par catégorie, tri et pagination, avec une adresse partageable pour chaque recherche. Un plan du site et des données structurées aident les moteurs de recherche.
- **Circuit de relecture** : un profil passe de brouillon à relecture, puis à publié. Un contributeur ne modifie que ses propres brouillons, un éditeur peut tout relire et publier.
- **Publication programmée** : un éditeur choisit la date et l'heure, dans son fuseau horaire. Le profil devient public tout seul. La date peut être déplacée ou annulée jusque-là.
- **Historique** : chaque profil garde la trace de qui l'a créé, modifié ou publié, et quand. Chaque modification s'ouvre pour comparer l'ancien et le nouveau texte, mots changés marqués, et retrouver un passage effacé.
- **Notification** : l'auteur reçoit un e-mail, envoyé par la file d'attente, quand un éditeur publie son profil.
- **Français et anglais** : le site suit la langue du navigateur, et un bouton permet d'en changer. Chaque profil accepte une biographie par langue, et les e-mails suivent le choix du lecteur.
- **API REST versionnée** : les mêmes règles que le site, des jetons Sanctum et une documentation OpenAPI sur `/api/documentation`.
- **Mode démo** : deux comptes en un clic, sans inscription ni envoi d'image.

![La relecture d'un profil par un éditeur, avec son historique](docs/relecture.png)

## Architecture

Le site et l'API partagent le même code métier. Les contrôleurs lisent la requête, appellent une action et choisissent la réponse.

```text
Site Inertia ─┐
              ├─ Form Request ─ Action ─ Policy ─ Modèle Eloquent
API v1 ───────┘
```

| Dossier | Rôle |
| --- | --- |
| `app/Actions/Stars` | Un cas d'usage par classe : créer, modifier, changer le statut, supprimer |
| `app/Data` | Objets typés et immuables transmis aux actions |
| `app/Enums` | Rôles, catégories et statuts. `StarStatus` définit les passages autorisés d'un statut à l'autre |
| `app/Policies` | Qui peut voir, modifier ou publier un profil |
| `app/Builders` | Les requêtes du catalogue, réutilisées par le site et l'API |
| `resources/js` | Pages et composants Vue typés |
| `lang` | Les textes français, partagés par Laravel et Vue |

Quelques choix :

- **Les règles sont à un seul endroit.** Un changement de statut interdit est refusé par l'énumération, que la demande vienne du site ou de l'API (réponse 409).
- **L'historique est écrit dans la même transaction que la modification.** L'un ne peut pas exister sans l'autre.
- **Les droits sont vérifiés dans l'action, sur la ligne verrouillée.** Deux demandes simultanées ne peuvent pas contourner la relecture.
- **Pas de couche « repository ».** Eloquent et un query builder dédié suffisent à cette taille de projet.

## Installation

Il faut PHP 8.4 ou plus récent (la démo tourne sur PHP 8.5), Composer et Node.js 24 ou plus récent (`nvm use` lit la version dans `.nvmrc`). La base par défaut est SQLite. MySQL et MariaDB conviennent aussi : créez une base vide et remplissez les lignes `DB_` de `.env` avant la migration. Les dates y sont enregistrées en UTC, quel que soit le fuseau du serveur.

```bash
git clone https://github.com/antoinegreuzard/projet-stars.git
cd projet-stars
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

Le site répond sur <http://localhost:8000>. Deux comptes sont créés, avec le mot de passe `demo-password` :

| Compte | Rôle |
| --- | --- |
| `editor@example.com` | Éditeur |
| `contributor@example.com` | Contributeur |

Pour changer le rôle d'un compte : `php artisan user:role adresse@example.com editor`. Un éditeur doit d'abord activer la double authentification depuis sa page de compte ; sans elle, il n'a que les droits d'un contributeur. Les deux comptes ci-dessus en sont dispensés, sauf en production.
Pour réinitialiser la double authentification d'un compte et lui faire choisir un nouveau mot de passe : `php artisan user:reset-two-factor adresse@example.com`. Vérifiez d'abord qui le demande.
Pour envoyer les e-mails en attente : `php artisan queue:work`.
Pour publier les profils programmés à l'heure prévue : `php artisan schedule:work` en développement. L'image Docker s'en charge seule. Sur un autre serveur, ajoutez cette ligne à `cron`, sans quoi rien n'est publié à la date choisie :

```
* * * * * cd /chemin/vers/projet-stars && php artisan schedule:run >> /dev/null 2>&1
```

## API

```bash
# Chercher dans le catalogue
curl "http://localhost:8000/api/v1/stars?category=music" -H "Accept: application/json"

# Obtenir un jeton
curl -X POST http://localhost:8000/api/v1/tokens -H "Accept: application/json" \
     -d "email=editor@example.com" -d "password=demo-password" -d "device_name=terminal"

# Publier un profil
curl -X PATCH http://localhost:8000/api/v1/stars/priya-raman/status -H "Accept: application/json" \
     -H "Authorization: Bearer JETON" -d "status=published"
```

Un compte protégé par la double authentification ajoute un code pour obtenir un jeton : `-d "code=123456"`.

> [!WARNING]
> Les clés de double authentification sont chiffrées avec `APP_KEY`. Si vous la perdez, ces comptes ne peuvent plus se connecter qu'avec un code de secours. Pour en changer, gardez l'ancienne dans `APP_PREVIOUS_KEYS`.

## Qualité

| Contrôle | Commande |
| --- | --- |
| Tests PHP | `php artisan test --coverage --min=90` |
| Analyse statique (Larastan, niveau 9) | `vendor/bin/phpstan analyse` |
| Style PHP | `vendor/bin/pint --test` |
| Style, règles Vue et types des tests | `npm run lint` et `npm run format:check` |
| Tests de l'interface, couverture de 90 % au moins | `npm test` |
| Tests dans un navigateur | `npm run build`, puis `npm run test:e2e` |
| Types TypeScript et build | `npm run build` |

L'intégration continue lance tous ces contrôles sur PHP 8.4 et 8.5 (et sur PHP 8.6, à titre indicatif), exige 90 % de couverture en PHP comme en TypeScript, vérifie les failles connues des dépendances, puis teste l'image Docker de la démo.

### Types de tests

| Type | PHP | Interface et navigateur |
| --- | --- | --- |
| Unitaires | `tests/Unit` | `tests/js/unit` |
| Intégration | `tests/Feature` | `tests/js/integration` |
| Contrat | `tests/Contract` : l'API répond comme sa documentation OpenAPI | `tests/js/contract` : l'interface suit la même documentation |
| Non-régression | `vendor/bin/phpunit --group regression` | `tests/js/regression` et `tests/browser/regression` |
| De bout en bout | | `npm run test:e2e` (`tests/browser/e2e`) |
| Acceptation | | `npm run test:e2e` (`tests/browser/acceptance`), d'après les scénarios de `specs/` |
| Smoke | | `npm run test:smoke` |
| Performance | `tests/Performance` : nombre de requêtes SQL constant | `npm run test:performance` : affichage, stabilité et poids des scripts |
| Charge | | `npm run test:load` : 20 visiteurs pendant 10 secondes |
| Régression visuelle | | `npm run test:visual` (demande Docker) |

La première fois, installez le navigateur avec `npx playwright install chromium`. Playwright démarre lui-même un site avec sa propre base. Pour lancer les tests smoke, performance, charge et visuels sur un site déjà démarré, donnez son adresse dans `BASE_URL`. Ne visez pas la démo en ligne avec les tests de charge.

Après un changement d'apparence voulu, mettez à jour les images de référence, puis relisez-les avant de les valider :

```bash
npm run test:visual -- --update-snapshots
```

## Travailler avec des agents de code

- [`AGENTS.md`](AGENTS.md) donne aux agents les commandes, l'architecture et les règles du projet. `CLAUDE.md` le reprend pour Claude Code.
- `.claude/agents` contient deux agents de relecture, un pour le code PHP et un pour l'interface.
- Les évolutions importantes suivent [Spec Kit](https://github.com/github/spec-kit) : `/speckit-specify`, `/speckit-plan`, `/speckit-tasks`, puis `/speckit-implement`. Les principes du projet sont dans [sa constitution](.specify/memory/constitution.md).
- [`specs/`](specs) décrit le fonctionnement actuel : [catalogue](specs/001-public-catalogue/spec.md), [comptes et rôles](specs/002-accounts-and-roles/spec.md), [publication](specs/003-publishing-workflow/spec.md), [API](specs/004-rest-api/spec.md), [démo](specs/005-public-demo/spec.md), [commentaires de relecture](specs/006-review-comments/spec.md) et [langues](specs/007-french-and-english/spec.md). Chaque évolution part de là.

## Démo gratuite sur Render

La démo en ligne est sur <https://stars.antoinegreuzard.fr>.

`render.yaml` décrit ce service web gratuit, construit avec le `Dockerfile`. Pour déployer votre copie, retirez de ce fichier `domains` et `APP_URL`, puis choisissez **New > Blueprint** dans Render.

Render suit le dépôt GitHub : chaque changement de `main` est déployé une fois l'intégration continue réussie, et chaque pull request reçoit une démo temporaire. Les liens sont dans les déploiements GitHub.

Les mises à jour de dépendances proposées par Depfu sont fusionnées automatiquement après trois jours, le temps qu'une version piégée soit repérée. Les correctifs de sécurité n'attendent pas. Dependabot propose les mises à jour des actions GitHub, à fusionner à la main.

La démo n'a pas de base externe : à chaque démarrage, elle recrée sa base SQLite et ses profils. L'offre gratuite met le service en veille après 15 minutes sans visite, et la première visite suivante attend environ une minute.

Pour l'essayer en local :

```bash
docker build -t projet-stars .
docker run --rm -p 8080:8080 -e DEMO_MODE=true projet-stars
```

## Portraits

Certaines stars fictives ont un portrait, les autres gardent une affiche dessinée à partir de leurs initiales. Ces portraits sont générés par IA avec Canva et portent la mention IPTC correspondante dans leurs métadonnées. Ils ne représentent aucune personne réelle. La photo d'Antoine Greuzard n'est pas couverte par la licence du projet.

## Licence

[MIT](LICENSE)
