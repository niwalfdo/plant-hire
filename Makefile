COMPOSE ?= docker compose
BACKEND ?= backend
FRONTEND ?= frontend

.PHONY: help up down build rebuild restart logs ps \
	backend-shell frontend-shell mysql-shell redis-cli \
	composer-install composer-update npm-install \
	key-generate migrate migrate-fresh seed fresh \
	test pint pint-test lint frontend-build \
	artisan tinker setup prod-config cfn-validate

help: ## Show available commands
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-22s\033[0m %s\n", $$1, $$2}'

up: ## Start all services
	$(COMPOSE) up -d

down: ## Stop all services
	$(COMPOSE) down

build: ## Build container images
	$(COMPOSE) build

rebuild: ## Rebuild images without cache
	$(COMPOSE) build --no-cache

restart: ## Restart all services
	$(COMPOSE) restart

logs: ## Tail logs from all services
	$(COMPOSE) logs -f

ps: ## Show running services
	$(COMPOSE) ps

backend-shell: ## Open a shell in the backend container (as app user)
	$(COMPOSE) exec -u app $(BACKEND) bash

frontend-shell: ## Open a shell in the frontend container
	$(COMPOSE) exec -u node $(FRONTEND) sh

mysql-shell: ## Open a MySQL client shell
	$(COMPOSE) exec mysql mysql -u$${DB_USERNAME:-plant_hire} -p$${DB_PASSWORD:-secret} $${DB_DATABASE:-plant_hire}

redis-cli: ## Open redis-cli
	$(COMPOSE) exec redis redis-cli

composer-install: ## Install PHP dependencies
	$(COMPOSE) exec -u app $(BACKEND) composer install

composer-update: ## Update PHP dependencies
	$(COMPOSE) exec -u app $(BACKEND) composer update

npm-install: ## Install frontend dependencies
	$(COMPOSE) exec -u node $(FRONTEND) npm install

key-generate: ## Generate Laravel APP_KEY
	$(COMPOSE) exec -u app $(BACKEND) php artisan key:generate

migrate: ## Run database migrations
	$(COMPOSE) exec -u app $(BACKEND) php artisan migrate --force

migrate-fresh: ## Drop all tables and re-run migrations
	$(COMPOSE) exec -u app $(BACKEND) php artisan migrate:fresh --force

seed: ## Run database seeders
	$(COMPOSE) exec -u app $(BACKEND) php artisan db:seed --force

fresh: ## Recreate containers, reinstall deps, migrate
	$(COMPOSE) down -v
	$(COMPOSE) up -d --build
	@./scripts/wait-for-healthy.sh mysql 180
	@./scripts/wait-for-healthy.sh redis 120
	@./scripts/wait-for-healthy.sh backend 180
	$(COMPOSE) exec -u app $(BACKEND) composer install
	$(COMPOSE) exec -u node $(FRONTEND) npm install
	$(COMPOSE) exec -u app $(BACKEND) php artisan key:generate --force
	$(COMPOSE) exec -u app $(BACKEND) php artisan migrate --force

test: ## Run backend tests
	$(COMPOSE) exec -u app $(BACKEND) php artisan test

pint: ## Format backend PHP with Laravel Pint
	$(COMPOSE) exec -u app $(BACKEND) vendor/bin/pint

pint-test: ## Check backend formatting (CI mode)
	$(COMPOSE) exec -u app $(BACKEND) vendor/bin/pint --test

lint: ## Run frontend ESLint
	$(COMPOSE) exec -u node $(FRONTEND) npm run lint

frontend-build: ## Build frontend for production
	$(COMPOSE) exec -u node $(FRONTEND) npm run build

artisan: ## Run an artisan command: make artisan c="route:list"
	$(COMPOSE) exec -u app $(BACKEND) php artisan $(c)

tinker: ## Open Laravel Tinker
	$(COMPOSE) exec -u app $(BACKEND) php artisan tinker

prod-config: ## Validate production compose file syntax
	BACKEND_IMAGE=ghcr.io/niwalfdo/plant-hire-backend:local \
	NGINX_IMAGE=ghcr.io/niwalfdo/plant-hire-nginx:local \
	$(COMPOSE) -f docker-compose.prod.yml config >/dev/null
	@echo "docker-compose.prod.yml OK"

cfn-validate: ## Validate CloudFormation template (requires AWS creds)
	aws cloudformation validate-template \
		--region $${AWS_REGION:-ap-southeast-2} \
		--template-body file://infrastructure/cloudformation/infrastructure.yml >/dev/null
	@echo "CloudFormation template OK"

setup: ## First-time local setup
	@test -f .env || cp .env.example .env
	@test -f backend/.env || cp backend/.env.example backend/.env
	@test -f frontend/.env || cp frontend/.env.example frontend/.env
	$(COMPOSE) build
	$(COMPOSE) up -d mysql redis mailpit backend
	@./scripts/wait-for-healthy.sh mysql 180
	@./scripts/wait-for-healthy.sh redis 120
	@./scripts/wait-for-healthy.sh backend 180
	$(COMPOSE) up -d nginx frontend
	$(COMPOSE) exec -u app $(BACKEND) composer install
	$(COMPOSE) exec -u app $(BACKEND) php artisan key:generate --force
	$(COMPOSE) exec -u app $(BACKEND) php artisan migrate --force
	$(COMPOSE) exec -u node $(FRONTEND) npm install
	@echo ""
	@echo "Setup complete."
	@echo "  API:      http://localhost:8080/api/health"
	@echo "  Frontend: http://localhost:5173"
	@echo "  Mailpit:  http://localhost:8025"
