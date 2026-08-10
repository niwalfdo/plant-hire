# Plant Hire Management System (Demo)

Portfolio-quality demo application that showcases a modern **Laravel + Vue + Docker** stack with an AWS-oriented architecture.

This project is intentionally generic. It does **not** copy any proprietary plant-hire system, branding, or business logic.

## What this repository includes

### Local development

- Explicit Docker Compose development environment (no Laravel Sail)
- Laravel 13 REST API (PHP 8.4) with Sanctum SPA cookie auth
- Vue 3 + TypeScript management UI (Vite, Vue Router, Pinia, Axios, Tailwind CSS)
- MySQL 8, Redis, Mailpit, Nginx, PHP-FPM
- Health/readiness endpoints (`GET /api/health`, `GET /api/ready`)
- Domain CRUD for customers, equipment, operators, hire jobs, assignments, and status transitions
- Seeded demo dispatcher account and sample fleet/hire data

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
make seed
```

`make setup` will:

1. Copy example env files if needed
2. Build images
3. Start containers
4. Install Composer and npm dependencies
5. Generate the Laravel application key
6. Run migrations

## Demo login

After seeding (`make seed`):

| Field | Value |
|---|---|
| Email | `demo@plant-hire.local` |
| Password | `password` |

Open the Vue app at http://localhost:5173 and sign in.

## Useful URLs

| Service | URL |
|---|---|
| Vue SPA | http://localhost:5173 |
| Laravel API / Nginx | http://localhost:8080 |
| Health endpoint | http://localhost:8080/api/health |
| Mailpit UI | http://localhost:8025 |
| MySQL (optional host access) | `localhost:3306` |

## What you can demonstrate

1. Sign in as the demo dispatcher
2. Browse the operations dashboard
3. Manage customers, equipment, and operators
4. Create a hire job, advance its status (`draft → quoted → confirmed → in_progress → completed`)
5. Assign plant (+ optional operator) to a hire job and review status history

## Developer commands

```bash
make help              # List commands
make up                # Start services
make down              # Stop services
make seed              # Seed demo data
make test              # Backend tests
make pint              # Format PHP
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

### Authentication

First-party SPA cookie/session authentication via Laravel Sanctum:

- `GET /sanctum/csrf-cookie`
- `POST /login` / `POST /logout`
- `GET /api/user` and protected `/api/*` resources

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

## CI/CD

| Workflow | Purpose |
|---|---|
| `.github/workflows/ci.yml` | Lint/test/build on PRs and `main` |
| `.github/workflows/deploy.yml` | Build GHCR images and deploy to EC2 after `main` updates |

## Documentation

- [Architecture](docs/architecture.md)
- [Domain model](docs/domain-model.md)
- [AWS deployment](docs/aws-deployment.md)
- [AWS cost notes](docs/aws-cost-notes.md)
- [CakePHP → Laravel migration strategy](docs/migration-strategy.md)
- [GitHub Flow](docs/github-flow.md)

## Intentionally deferred

- Compliance document upload UI
- Assignment overlap-prevention rules
- Billing/invoicing
- Role-based authorisation policies beyond authenticated access
