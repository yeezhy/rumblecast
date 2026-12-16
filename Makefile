# Raccourcis pour le développement : tout passe par Docker Compose.
.PHONY: build up down logs sh composer console test phpstan check

# Conteneurs avec l'UID/GID de l'hôte : bash n'exporte pas UID et ne définit pas GID.
export UID := $(shell id -u)
export GID := $(shell id -g)

DC = docker compose
PHP = $(DC) exec php

build: ## Construit l'image PHP
	$(DC) build

up: ## Démarre PHP, Postgres, Mercure et le worker
	$(DC) up -d --wait

down: ## Arrête la stack
	$(DC) down

logs: ## Affiche les logs
	$(DC) logs -f

sh: ## Ouvre un shell dans le conteneur PHP
	$(PHP) sh

composer: ## make composer c="require foo/bar"
	$(PHP) composer $(c)

console: ## make console c="debug:router"
	$(PHP) php bin/console $(c)

test: ## Lance PHPUnit
	$(PHP) composer test

phpstan: ## Lance PHPStan (niveau max + règles d'architecture)
	$(PHP) composer phpstan

check: ## PHPStan puis PHPUnit
	$(PHP) composer check