# Plant Hire Management System (Demo)

Portfolio-quality demo application that showcases a modern **Laravel + Vue + Docker** stack with an AWS-oriented architecture.

This project is intentionally generic. It does **not** copy any proprietary plant-hire system, branding, or business logic. Domain features (customers, equipment, operators, hire jobs) will be added in later phases.

## What this phase includes

- Explicit Docker Compose development environment (no Laravel Sail)
- Laravel 13 REST API (PHP 8.4) with Sanctum prepared for first-party SPA cookie auth
- Vue 3 + TypeScript SPA (Vite, Vue Router, Pinia, Axios, Tailwind CSS)
- MySQL 8, Redis, Mailpit, Nginx, PHP-FPM
- Health endpoint (`GET /api/health`) consumed by the Vue home screen
- Backend feature test, Pint, ESLint/Prettier
- GitHub Actions CI workflow (lint/test/build only; no deploy yet)

## Requirements

You only need:

- Docker
- Docker Compose
- Git
- Make (optional but recommended)

You do **not** need PHP, Composer, Node.js, or MySQL installed on the host for day-to-day development.

## First-time setup

```bash
git clone <repository-url> plant-hire-demo
cd plant-hire-demo
cp .env.example .env
# On macOS, set WWWUSER/WWWGROUP to your host ids:
#   id -u   # e.g. 501
#   id -g   # e.g. 20
make setup
```

`make setup` will:

1. Copy example env files if needed
2. Build images
3. Start containers
4. Install Composer and npm dependencies
5. Generate the Laravel application key
6. Run migrations (Laravel/Sanctum default tables only)

Manual equivalent:

```bash
cp .env.example .env
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env
make build
make up
make composer-install
make key-generate
make migrate
make npm-install
```

## Useful URLs

| Service | URL |
|---|---|
| Laravel API / Nginx | http://localhost:8080 |
| Health endpoint | http://localhost:8080/api/health |
| Vue development server | http://localhost:5173 |
| Mailpit UI | http://localhost:8025 |
| MySQL (optional host access) | `localhost:3306` |

Internal Docker hostnames:

- MySQL: `mysql`
- Redis: `redis`
- Mailpit SMTP: `mailpit:1025`
- PHP-FPM: `backend:9000`

## Developer commands

```bash
make help              # List commands
make up                # Start services
make down              # Stop services
make build             # Build images
make rebuild           # Rebuild without cache
make restart           # Restart services
make logs              # Tail logs
make ps                # Service status
make backend-shell     # Shell into PHP container
make frontend-shell    # Shell into Node container
make mysql-shell       # MySQL client
make redis-cli         # Redis CLI
make composer-install  # Install PHP deps
make npm-install       # Install JS deps
make migrate           # Run migrations
make fresh             # Recreate volumes + reinstall + migrate
make test              # Backend tests
make pint              # Format PHP
make pint-test         # Pint check mode
make lint              # Frontend lint
make frontend-build    # Production frontend build
make artisan c="..."   # Run artisan command
```

## Architecture

```mermaid
flowchart LR
  Browser -->|http://localhost:5173| Vue[Vue Vite Dev Server]
  Browser -->|http://localhost:8080| Nginx
  Vue -->|REST JSON + cookies| Nginx
  Nginx -->|FastCGI| PHP[PHP-FPM Laravel API]
  PHP --> MySQL[(MySQL 8)]
  PHP --> Redis[(Redis)]
  PHP --> Mailpit[Mailpit SMTP]
  Browser -->|http://localhost:8025| MailpitUI[Mailpit UI]
```

Logical separation:

- `backend/` — Laravel API application
- `frontend/` — Vue SPA
- `docker/` — infrastructure definitions
- `docs/` — architecture and migration guidance

### Authentication direction

Preferred approach: **first-party SPA cookie/session authentication** using Laravel Sanctum.

Why:

- Frontend and API are intended to be same-site / first-party in production
- Cookie + CSRF protection is a strong default for browser SPAs
- Avoids long-lived bearer tokens in frontend storage

Token authentication remains available via Sanctum personal access tokens for non-browser clients if needed later.

## Testing

Backend:

```bash
make test
# or
docker compose exec backend php artisan test
```

Frontend:

- Lint: `make lint`
- Type-check + production build: `make frontend-build`

A larger frontend unit-test suite is intentionally deferred.

## CI/CD

GitHub Actions workflow: `.github/workflows/ci.yml`

Runs on:

- pushes to `main`
- pull requests

Current pipeline:

1. Checkout
2. Install backend dependencies
3. Prepare Laravel test environment
4. Run Pint (`--test`)
5. Run backend tests
6. Install frontend dependencies
7. Lint frontend
8. Type-check and build frontend

Deployment is intentionally not included yet. A future workflow can be added as `.github/workflows/deploy.yml`.

## Future AWS deployment (planned)

Approximate target architecture:

```text
Internet
   |
 HTTPS
   |
  EC2 (Nginx + Laravel API + Vue production build)
   |
   +-- Amazon RDS MySQL
   +-- Amazon S3 (uploads)
   +-- CloudWatch (logs/metrics)
```

Possible later additions: ALB, Auto Scaling, ElastiCache Redis, CloudFront, Route 53, ACM.

Current design choices that support this later:

- Environment-driven configuration (no hard-coded infra hosts)
- Filesystem disk selectable via env (local now, S3 later)
- Redis/cache/queue/session drivers externalised
- Logs can be redirected to stdout/stderr for CloudWatch agents
- Dockerfiles structured for future multi-stage production builds

## Branching / GitHub Flow

This repo uses GitHub Flow:

- `main` is the default, always-deployable branch
- Create short-lived branches (`feature/*`, `fix/*`, `chore/*`, `docs/*`)
- Open pull requests into `main`
- Merge only after review and green CI

See [docs/github-flow.md](docs/github-flow.md) for the full workflow.

## Documentation

- [Architecture](docs/architecture.md)
- [Domain model](docs/domain-model.md)
- [CakePHP → Laravel migration strategy](docs/migration-strategy.md)
- [GitHub Flow](docs/github-flow.md)

## Current scope / next step

Infrastructure and domain modelling are in place (migrations, Eloquent models, factories, demo seed data, status history).

**Recommended next step:** REST API resources for Customers / Equipment / Hire Jobs (Form Requests, API Resources, policies), then Vue management screens.
