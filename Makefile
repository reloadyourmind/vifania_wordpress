.PHONY: install install-js install-php build build-shared build-calendar build-donate \
	dev up down logs init clean lint lint-php lint-js fix fix-php fix-js shell-node shell-php help

DOCKER_COMPOSE := docker compose

# USE_DOCKER=1  → yarn/composer inside docker compose (default when Docker is available).
# USE_DOCKER=0  → yarn/composer on the host (GitHub Actions, or: make USE_DOCKER=0 build).
ifndef USE_DOCKER
  ifneq ($(CI),)
    USE_DOCKER := 0
  else
    HAS_DOCKER := $(shell command -v docker >/dev/null 2>&1 && $(DOCKER_COMPOSE) version >/dev/null 2>&1 && echo 1)
    USE_DOCKER := $(if $(HAS_DOCKER),1,0)
  endif
endif

ifeq ($(USE_DOCKER),1)
  NODE := $(DOCKER_COMPOSE) run --rm node
  PHP  := $(DOCKER_COMPOSE) run --rm php
  define yarn
	$(NODE) sh -c "yarn $(1)"
  endef
  define composer
	$(PHP) $(1)
  endef
  define run_sh
	$(NODE) sh -c "$(1)"
  endef
else
  define yarn
	yarn $(1)
  endef
  define composer
	composer $(1)
  endef
  define run_sh
	$(1)
  endef
endif

help:
	@echo "Vifania WordPress — make targets (USE_DOCKER=$(USE_DOCKER))"
	@echo ""
	@echo "  install          yarn + composer dependencies"
	@echo "  build            production build (shared → calendar → donate)"
	@echo "  dev              docker up + yarn watch"
	@echo "  lint / fix       PHP and JS linters"
	@echo "  init             import DB dump + block migrations"
	@echo ""
	@echo "  USE_DOCKER=0     run yarn/composer on host (CI default)"
	@echo "  USE_DOCKER=1     run yarn/composer in containers (local default)"

install: install-js install-php

install-js:
	$(call yarn,install)

install-php:
	$(call composer,install)

build: build-shared build-calendar build-donate

build-shared:
	$(call yarn,workspace vifania-shared build)

build-calendar:
	$(call yarn,workspace vifania-service-calendar build)

build-donate:
	$(call yarn,workspace vifania-donate-button build)

dev: up
	$(call yarn,start)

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
	$(call run_sh,rm -rf node_modules plugins/*/node_modules plugins/*/build vendor .php-cs-fixer.cache)

lint: lint-php lint-js

lint-php:
	$(call composer,run lint:php)

lint-js:
	$(call yarn,lint:js)

fix: fix-php fix-js

fix-php:
	$(call composer,run fix:php:all)

fix-js:
	$(call yarn,fix:js)

shell-node:
ifeq ($(USE_DOCKER),1)
	$(NODE) sh
else
	@echo "shell-node requires USE_DOCKER=1" >&2; exit 1
endif

shell-php:
ifeq ($(USE_DOCKER),1)
	$(DOCKER_COMPOSE) run --rm --entrypoint sh php
else
	@echo "shell-php requires USE_DOCKER=1" >&2; exit 1
endif
