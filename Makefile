SHELL := /bin/bash

# Terminal colors for the help menu (ANSI escapes)
ESC := \033
BOLD := $(ESC)[1m
RESET := $(ESC)[0m
RED := $(ESC)[31m
GREEN := $(ESC)[32m
YELLOW := $(ESC)[33m
BLUE := $(ESC)[34m
MAGENTA := $(ESC)[35m
CYAN := $(ESC)[36m

# Configurable variables (override on the command line)
COMPOSE ?= docker compose
PHP_SERVICE ?= php
DB_SERVICE ?= db
# Extra args used when calling test or composer targets
ARGS ?=
PKG ?=
CMD ?=

.PHONY: help up down build restart ps logs exec-php exec-db shell-php shell-db test test-coverage composer-update composer-install migrate migrate-status db-create db-drop branch-and-upgrade
# Emoji/icons (may not render in all terminals)
ICON_DOCKER := 🐳
ICON_PHP := 🐘
ICON_DB := 🗄️
ICON_TEST := 🧪
ICON_UP := ⬆️
ICON_BRANCH := 🌿
ICON_WARN := ⚠️
ICON_OK := ✅

help:
	@printf "$(BOLD)$(CYAN)dev-toolkit Makefile$(RESET)\n"
	@printf "$(MAGENTA)Usage:$(RESET) make <target> [VAR=value]\n\n"
	@printf "$(BOLD)Services$(RESET)\n"
	@printf "  $(GREEN)up$(RESET)               Start containers (detached)\n"
	@printf "  $(GREEN)down$(RESET)             Stop containers\n"
	@printf "  $(GREEN)build$(RESET)            Build containers (pull latest images)\n"
	@printf "  $(GREEN)restart$(RESET)          Restart the stack\n"
	@printf "  $(GREEN)ps$(RESET)               Show container status\n"
	@printf "  $(GREEN)logs$(RESET)             Tail service logs\n\n"
	@printf "$(BOLD)Container Helpers$(RESET)\n"
	@printf "  $(YELLOW)exec-php$(RESET)        Run a command in the php container: \n"
	@printf "      make exec-php CMD=\"composer install\"\n"
	@printf "  $(YELLOW)exec-db$(RESET)         Run a command in the db container: \n"
	@printf "      make exec-db CMD=\"mysql -u root -p -e 'SHOW DATABASES;'\"\n"
	@printf "  $(YELLOW)shell-php$(RESET)       Open an interactive shell in php container\n"
	@printf "  $(YELLOW)shell-db$(RESET)        Open an interactive shell in db container\n\n"
	@printf "$(BOLD)Development & Tests$(RESET)\n"
	@printf "  $(BLUE)test$(RESET)              Run PHPUnit inside php container (APP_ENV=test)\n"
	@printf "  $(BLUE)test-coverage$(RESET)     Run tests with coverage to var/coverage\n"
	@printf "  $(BLUE)composer-install$(RESET)  Run composer install inside php container\n"
	@printf "  $(BLUE)composer-update$(RESET)   Run composer update inside php container (PKG=...)\n\n"
	@printf "$(BOLD)Database & Migrations$(RESET)\n"
	@printf "  $(RED)migrate$(RESET)            Run doctrine:migrations:migrate --no-interaction\n"
	@printf "  $(RED)migrate-status$(RESET)     Show doctrine migrations status\n"
	@printf "  $(RED)db-create$(RESET)          Create the database (if not exists)\n"
	@printf "  $(RED)db-drop$(RESET)            Drop the database (if exists; use with care)\n\n"
	@printf "$(MAGENTA)Examples:$(RESET)\n"
	@printf "  make up\n"
	@printf "  make exec-php CMD=\"composer update doctrine/orm --with-all-dependencies\"\n"
	@printf "  make test ARGS=\"--filter testLogin\"\n"
	@printf "  make branch-and-upgrade PKG=\"doctrine/orm\"\n"

# Bring up containers
up:
	@$(COMPOSE) up -d

# Stop and remove containers
down:
	@$(COMPOSE) down

# Build containers (pull latest images)
build:
	@$(COMPOSE) build --pull

restart: down up

ps:
	@$(COMPOSE) ps

logs:
	@$(COMPOSE) logs -f --tail=200

# Execute a command in the php container (non-interactive)
# Example: make exec-php CMD="composer install"
exec-php:
	@if [ -z "$(CMD)" ]; then echo "Usage: make exec-php CMD=\"your command\""; exit 1; fi
	@$(COMPOSE) exec $(PHP_SERVICE) bash -lc "$(CMD)"

# Execute a command in the db container (non-interactive)
# Example: make exec-db CMD="mysql -u symfony -p -e 'SHOW DATABASES;'"
exec-db:
	@if [ -z "$(CMD)" ]; then echo "Usage: make exec-db CMD=\"your command\""; exit 1; fi
	@$(COMPOSE) exec $(DB_SERVICE) bash -lc "$(CMD)"

# Interactive shells
shell-php:
	@$(COMPOSE) exec $(PHP_SERVICE) bash

shell-db:
	@$(COMPOSE) exec $(DB_SERVICE) bash

# Run tests inside php container. Override ARGS for phpunit args.
# Example: make test ARGS="--filter testLogin"
test:
	@echo "Running tests inside $(PHP_SERVICE) (APP_ENV=test)"
	@$(COMPOSE) exec -T $(PHP_SERVICE) bash -lc "APP_ENV=test ./vendor/bin/phpunit $(ARGS)"

# Run tests with coverage (requires Xdebug or PCOV configured)
test-coverage:
	@echo "Running tests with coverage output to var/coverage"
	@$(COMPOSE) exec -T $(PHP_SERVICE) bash -lc "APP_ENV=test XDEBUG_MODE=coverage ./vendor/bin/phpunit --coverage-html var/coverage $(ARGS)"

# Composer helpers
composer-install:
	@$(COMPOSE) exec $(PHP_SERVICE) bash -lc "composer install"

# Optionally set PKG to limit which package(s) to update. Example: make composer-update PKG="doctrine/orm"
composer-update:
	@echo "Running composer update inside $(PHP_SERVICE)"
	@$(COMPOSE) exec $(PHP_SERVICE) bash -lc "composer update $(PKG) --with-all-dependencies"

# Create a branch and run composer update safely, then run tests.
# Usage: make branch-and-upgrade PKG="doctrine/orm" (PKG optional)
branch-and-upgrade:
	@BRANCH_NAME="upgrade-$(shell date +%Y%m%d%H%M%S)"; \
	echo "$(ICON_BRANCH) Creating branch $$BRANCH_NAME"; \
	git checkout -b $$BRANCH_NAME; \
	if [ -n "$(PKG)" ]; then UPD_CMD="composer update $(PKG) --with-all-dependencies"; else UPD_CMD="composer update --with-all-dependencies"; fi; \
	echo "$(ICON_PHP) Running update in php container: $$UPD_CMD"; \
	$(COMPOSE) exec $(PHP_SERVICE) bash -lc "$$UPD_CMD" || (echo "$(ICON_WARN) Composer update failed"; git checkout -; git branch -D $$BRANCH_NAME; exit 1); \
	echo "$(ICON_TEST) Running tests"; \
	$(COMPOSE) exec -T $(PHP_SERVICE) bash -lc "APP_ENV=test ./vendor/bin/phpunit" || (echo "$(ICON_WARN) Tests failed after update"; echo "You can inspect changes on branch $$BRANCH_NAME"; exit 1); \
	echo "$(ICON_OK) Upgrade & tests succeeded on branch $$BRANCH_NAME"; \
	echo "If you want to keep the branch, push it: git push origin $$BRANCH_NAME"

# Doctrine migration helpers
migrate:
	@$(COMPOSE) exec $(PHP_SERVICE) bash -lc "php bin/console doctrine:migrations:migrate --no-interaction"

migrate-status:
	@$(COMPOSE) exec $(PHP_SERVICE) bash -lc "php bin/console doctrine:migrations:status"

# Database create/drop
db-create:
	@$(COMPOSE) exec $(PHP_SERVICE) bash -lc "php bin/console doctrine:database:create --if-not-exists"

# Use with care
db-drop:
	@$(COMPOSE) exec $(PHP_SERVICE) bash -lc "php bin/console doctrine:database:drop --force --if-exists"
