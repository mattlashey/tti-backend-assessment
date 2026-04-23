.PHONY: up down build logs shell artisan migrate fresh seed test

up:
	docker compose up -d
	@echo "API → http://localhost:8000/api"

down:
	docker compose down

build:
	docker compose build --no-cache

logs:
	docker compose logs -f app

shell:
	docker compose exec app sh

# make artisan CMD="route:list"
artisan:
	docker compose exec app php artisan $(CMD)

migrate:
	docker compose exec app php artisan migrate --force

fresh:
	docker compose exec app php artisan migrate:fresh --seed --force

seed:
	docker compose exec app php artisan db:seed --force

test:
	docker compose run --no-deps --entrypoint /bin/sh --rm app -c "php artisan test"
