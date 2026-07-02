.PHONY: install install-php install-js build build-shared build-calendar build-donate \
	dev up down logs init clean lint lint-php lint-js fix fix-php fix-js shell-node shell-php

DOCKER_COMPOSE := docker compose
NODE := $(DOCKER_COMPOSE) run --rm node
PHP := $(DOCKER_COMPOSE) run --rm php
NODE_SH := $(NODE) sh -c
PHP_SH := $(PHP) sh -c

install: install-js install-php

install-js:
	docker run --rm --user "$(shell id -u):$(shell id -g)" -e HOME=/tmp -v $(PWD):/workspace -w /workspace node:26 yarn install

install-php:
	$(PHP) install

build: build-shared build-calendar build-donate

build-shared:
	$(NODE_SH) "yarn workspace vifania-shared build"

build-calendar:
	$(NODE_SH) "yarn workspace vifania-service-calendar build"

build-donate:
	$(NODE_SH) "yarn workspace vifania-donate-button build"

dev: up
	$(NODE_SH) "yarn start"

up:
	$(DOCKER_COMPOSE) up -d

down:
	$(DOCKER_COMPOSE) down

logs:
	$(DOCKER_COMPOSE) logs -f

init: up
	@./infrastructure/wait-for-db.sh
	@./infrastructure/init.sh

clean:
	$(NODE_SH) "rm -rf node_modules plugins/*/node_modules plugins/*/build vendor .php-cs-fixer.cache"

lint: lint-php lint-js

lint-php:
	$(PHP) lint:php

lint-js:
	$(NODE_SH) "yarn lint:js"

fix: fix-php fix-js

fix-php:
	$(PHP) fix:php:all

fix-js:
	$(NODE_SH) "yarn fix:js"

shell-node:
	$(NODE) sh

shell-php:
	$(PHP) sh
