# Atajos para el día a día. Uso: make <comando>
.PHONY: up down logs test test-backend test-shipping lint format

up:            ## Levanta todos los servicios
	docker compose up -d --build

down:          ## Apaga todos los servicios
	docker compose down

logs:          ## Ver los logs en vivo
	docker compose logs -f

test: test-backend test-shipping  ## Corre todos los tests

test-backend:  ## Tests de Laravel
	docker compose exec laravel php artisan test

test-shipping: ## Tests del servicio de envíos (Symfony)
	docker compose exec shipping vendor/bin/phpunit

lint:          ## Revisa estilo de código (Laravel y Next.js)
	docker compose exec laravel vendor/bin/pint --test
	docker compose exec frontend npm run lint

format:        ## Corrige el estilo de código de Laravel
	docker compose exec laravel vendor/bin/pint
