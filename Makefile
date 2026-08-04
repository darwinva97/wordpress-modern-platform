SHELL := /bin/sh
DC := docker compose
WP := $(DC) run --rm wp-cli --allow-root
PHP := $(DC) run --rm php

.DEFAULT_GOAL := help

.PHONY: help install up down logs shell export import status validate reset-db cache-clear build release package composer-install npm-install wp-install permissions

help:
	@printf "%s\n" "Targets: install up down logs shell export import status validate reset-db cache-clear build release package"

.env:
	cp .env.example .env

install: .env up composer-install npm-install build permissions wp-install import cache-clear

composer-install:
	$(PHP) composer install

npm-install:
	$(PHP) npm ci

up: .env
	$(DC) up -d --build

down:
	$(DC) down

logs:
	$(DC) logs -f --tail=150

shell:
	$(DC) exec php sh

wp-install:
	$(WP) core is-installed || $(WP) core install --url="$${WP_HOME:-http://localhost:8080}" --title="$${APP_NAME:-WordPress Modern Platform}" --admin_user=admin --admin_password=password --admin_email=admin@example.test
	$(WP) theme activate "$${WP_DEFAULT_THEME:-project-theme}"
	$(WP) plugin activate project-sync elementor || true

permissions:
	$(DC) run --rm --user root php sh -lc 'chgrp -R www-data web/app/uploads && chmod -R g+rwX web/app/uploads && find web/app/uploads -type d -exec chmod g+s {} +'

export:
	$(WP) project export

import:
	$(WP) project import

status:
	$(WP) project status

validate:
	$(WP) project validate

reset-db:
	$(WP) db reset --yes
	$(MAKE) wp-install

cache-clear:
	$(WP) cache flush || true
	$(WP) rewrite flush || true
	$(WP) elementor flush_css || true

build:
	$(PHP) npm run build

release:
	$(PHP) sh scripts/release.sh

package: release
	$(PHP) sh scripts/package.sh
