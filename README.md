# Rumblecast

Application web qui génère des chaînes d'effets REAPER pour recréer le son de basse d'un morceau.

Tout le projet tourne dans Docker : aucun PHP, Composer ou Symfony CLI n'est nécessaire sur la machine hôte.

## Prérequis

- Docker avec Docker Compose v2 (Docker Desktop sous Windows ou macOS)
- `make` est facultatif : chaque raccourci du `Makefile` est donné ci-dessous en commande `docker compose` brute

## Stack

| Service    | Rôle                                                     | Port hôte par défaut |
|------------|----------------------------------------------------------|----------------------|
| `php`      | Symfony 8.2 / PHP 8.4 servi par FrankenPHP               | `8080`               |
| `worker`   | Worker Symfony Messenger (`messenger:consume async`)     | -                    |
| `database` | PostgreSQL 17                                            | -                    |
| `mercure`  | Hub Mercure (progression des enquêtes en SSE)            | `3000`               |

Les ports se changent avec les variables `HTTP_PORT` et `MERCURE_PORT` (par exemple dans un fichier `.env` lu par Docker Compose, ou dans l'environnement du shell).

Les conteneurs `php` et `worker` tournent avec l'utilisateur de l'hôte (variables `UID` et `GID`), pour que les fichiers qu'ils créent (`vendor/`, `var/`…) vous appartiennent. Le `Makefile` les exporte. Sans `make`, attention : bash n'exporte pas `UID` et ne définit pas `GID`, donc Docker Compose prend la valeur par défaut `1000`. Si votre `id -u` ou `id -g` est différent, ajoutez à votre `~/.bashrc` :

```sh
export UID GID=$(id -g)
```

## Lancer le projet

```sh
docker compose build
docker compose run --rm --no-deps php composer install
docker compose up -d --wait
```

Puis ouvrir <http://localhost:8080>.

Arrêter la stack : `docker compose down` (ajouter `-v` pour supprimer aussi la base).

## Commandes courantes

Une fois la stack démarrée (`docker compose up -d`) :

| Action                                   | Avec make                              | Sans make                                          |
|------------------------------------------|----------------------------------------|----------------------------------------------------|
| Lancer les tests (PHPUnit)               | `make test`                            | `docker compose exec php composer test`            |
| Lancer PHPStan (niveau max + PHPat)      | `make phpstan`                         | `docker compose exec php composer phpstan`         |
| PHPStan puis PHPUnit                     | `make check`                           | `docker compose exec php composer check`           |
| Composer                                 | `make composer c="require foo/bar"`    | `docker compose exec php composer require foo/bar` |
| Console Symfony                          | `make console c="debug:router"`        | `docker compose exec php php bin/console debug:router` |
| Shell dans le conteneur PHP              | `make sh`                              | `docker compose exec php sh`                       |
| Logs                                     | `make logs`                            | `docker compose logs -f`                           |

Sans démarrer la stack, remplacer `exec php` par `run --rm --no-deps php` (c'est ce que fait la CI).

## Organisation du code

- `src/Core/` (`App\Core`) : le cœur en PHP pur (fiche son, enquête, catalogue, traduction, recette, script). Il ne dépend ni de Symfony, ni de Doctrine, ni de HTTP, ni des autres namespaces `App\` (ADR 0004). La règle est vérifiée par PHPStan via PHPat (`tests/Architecture/CoreIsolationRules.php`).
- `src/Controller/`, et le reste de `src/` : les adaptateurs (web, persistance, fournisseurs, Messenger).
- `templates/` : Twig ; `templates/base.html.twig` charge htmx (`public/js/vendor/htmx.min.js`, version 2.0.11).
- `translations/` : tous les textes de l'interface passent par Symfony Translation ; l'anglais est la langue par défaut (`messages.en.yaml`).
- `tests/` : PHPUnit (`tests/Web/` pour les tests `WebTestCase`).

Vocabulaire du domaine : `GLOSSARY.md`. Décisions : `docs/adr/`.

## Intégration continue

GitHub Actions (`.github/workflows/ci.yaml`) construit l'image Docker puis lance PHPStan et PHPUnit sur chaque pull request.