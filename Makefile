COMPOSE=docker compose
PHP= $(COMPOSE) exec inventory-control-web

make dev: stop build start packages

build: ## Builds containers
	$(COMPOSE) build

start: ## Starts containers
	$(COMPOSE) up -d

stop: ## Shuts down containers
	$(COMPOSE) down

packages: ## installs packages in github actions
	$(PHP) composer install --prefer-dist --no-interaction

sh: ## Opens a shell in running container
	$(PHP) bash

deliveo:
	$(PHP) php scripts/deliveo.php

deliveo-full:
	$(PHP) php scripts/deliveo.php 1