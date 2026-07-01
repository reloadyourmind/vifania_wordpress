.PHONY: install build build-shared build-calendar build-donate dev up down logs init clean

install:
	corepack yarn install

build: build-shared build-calendar build-donate

build-shared:
	corepack yarn workspace vifania-shared build

build-calendar:
	corepack yarn workspace vifania-service-calendar build

build-donate:
	corepack yarn workspace vifania-donate-button build

dev: up
	corepack yarn start

up:
	docker compose up -d

down:
	docker compose down

logs:
	docker compose logs -f

init: up
	@./infrastructure/wait-for-db.sh
	@./infrastructure/init.sh

clean:
	rm -rf node_modules plugins/*/node_modules plugins/*/build
