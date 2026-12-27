COMPOSE := docker compose

.PHONY: up down build ps logs shell migrate fresh seed test stan lint ci

up:
	$(COMPOSE) up -d

down:
	$(COMPOSE) down

build:
	$(COMPOSE) build --pull

ps:
	$(COMPOSE) ps

logs:
	$(COMPOSE) logs -f

shell:
	$(COMPOSE) exec app bash

migrate:
	$(COMPOSE) exec app php artisan migrate

fresh:
	$(COMPOSE) exec app php artisan migrate:fresh --seed

seed:
	$(COMPOSE) exec app php artisan db:seed

test:
	$(COMPOSE) exec app ./vendor/bin/pest

stan:
	$(COMPOSE) exec app ./vendor/bin/phpstan analyse --memory-limit=512M

lint:
	$(COMPOSE) exec app ./vendor/bin/pint --test

ci: lint stan test
