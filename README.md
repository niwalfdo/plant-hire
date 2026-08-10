# Plant Hire Management System (Demo)

Portfolio-quality demo application that showcases a modern **Laravel + Vue + Docker** stack with an AWS-oriented architecture.

This project is intentionally generic. It does **not** copy any proprietary plant-hire system, branding, or business logic. Domain features (customers, equipment, operators, hire jobs) will be added in later phases.

## What this repository includes

### Local development

- Explicit Docker Compose development environment (no Laravel Sail)
- Laravel 13 REST API (PHP 8.4) with Sanctum prepared for first-party SPA cookie auth
- Vue 3 + TypeScript SPA (Vite, Vue Router, Pinia, Axios, Tailwind CSS)
- MySQL 8, Redis, Mailpit, Nginx, PHP-FPM
- Health/readiness endpoints (`GET /api/health`, `GET /api/ready`)
- Domain models/migrations for customers, equipment, operators, hire jobs, assignments, compliance, status history

### AWS demonstration deployment

- Production Docker images (`docker-compose.prod.yml`)
- CloudFormation infrastructure in `infrastructure/cloudformation/`
- GitHub Actions OIDC deploy workflow (`.github/workflows/deploy.yml`)
- EC2 + RDS MySQL + S3 + CloudWatch + SSM-based deployment

See [docs/aws-deployment.md](docs/aws-deployment.md).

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

| Workflow | Purpose |
|---|---|
| `.github/workflows/ci.yml` | Lint/test/build on PRs and `main` |
| `.github/workflows/deploy.yml` | Build GHCR images and deploy to EC2 after `main` updates |

Deployment path:

```text
merge to main -> ci.yml -> deploy.yml -> OIDC -> SSM -> EC2 Docker -> /api/ready
```

## AWS demonstration mode

```text
Internet -> EC2 (Nginx + Laravel + Vue build + Redis)
              |-> RDS MySQL (private)
              |-> S3 uploads (private)
              |-> CloudWatch logs
```

Intentionally omitted for cost/simplicity: ALB, Auto Scaling, NAT Gateway, ElastiCache, CloudFront, Multi-AZ RDS.

Full guide: [docs/aws-deployment.md](docs/aws-deployment.md).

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
- [AWS deployment](docs/aws-deployment.md)
- [AWS cost notes](docs/aws-cost-notes.md)
- [CakePHP → Laravel migration strategy](docs/migration-strategy.md)
- [GitHub Flow](docs/github-flow.md)

## Current scope / next step

Local Docker, domain modelling, and AWS/production deployment scaffolding are in place.

**Recommended next step:** REST API resources for Customers / Equipment / Hire Jobs (Form Requests, API Resources, policies), then Vue management screens.
