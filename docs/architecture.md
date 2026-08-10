# Architecture

## Purpose

This document describes the system architecture for the Plant Hire Management System demo. The goal is a clean, migration-friendly Laravel/Vue platform that can later replace modules from a legacy CakePHP application without requiring a big-bang rewrite.

## System components

| Component | Local responsibility | AWS demo responsibility |
|---|---|---|
| Vue 3 SPA (`frontend/`) | Vite dev server | Static build served by Nginx |
| Laravel 13 API | PHP-FPM behind Nginx | Same, production image |
| Nginx | API reverse proxy | SPA + `/api` same-origin gateway |
| MySQL | Docker MySQL | Private Amazon RDS MySQL |
| Redis | Docker Redis | Docker Redis on EC2 |
| Mailpit | Local email UI | Not deployed (`MAIL_MAILER=log`) |
| Object storage | Local disk | Private S3 bucket |
| GitHub Actions | `ci.yml` | `ci.yml` + OIDC `deploy.yml` |

## Backend / frontend boundaries

- The frontend never talks to MySQL, Redis, or mail directly.
- The backend exposes a versionable REST API under `/api/*`.
- Shared contracts are JSON request/response payloads.
- Authentication is handled by Laravel; the SPA only stores session cookies issued by the API (Sanctum SPA mode).
- Controllers remain thin; significant operations should later live in action/service classes.
- Validation will use Form Requests when domain endpoints are introduced.

## Docker architecture

Local development uses an explicit Compose network (`plant-hire`) rather than Sail.

```mermaid
flowchart TB
  subgraph host [Host machine]
    B[Browser]
  end

  subgraph docker [Docker bridge: plant-hire]
    N[nginx :80]
    P[backend PHP-FPM :9000]
    F[frontend Node/Vite :5173]
    M[(mysql :3306)]
    R[(redis :6379)]
    MP[mailpit :1025/:8025]
  end

  B -->|8080| N
  B -->|5173| F
  B -->|8025| MP
  F -->|HTTP API| N
  N -->|FastCGI| P
  P --> M
  P --> R
  P --> MP
```

Design notes:

- Application source is bind-mounted for live development.
- MySQL and Redis data persist in named volumes.
- Health checks gate Nginx startup on PHP-FPM readiness and PHP on MySQL/Redis readiness.
- Dockerfiles are split so future production multi-stage builds can reuse a common base.

## API communication

Public / probe endpoints:

- `GET /api/health` — liveness/status
- `GET /api/ready` — readiness probe for deployment

Auth (Sanctum SPA):

- `GET /sanctum/csrf-cookie`
- `POST /login`, `POST /logout`
- `GET /api/user`

Authenticated domain resources:

- `GET /api/dashboard`
- `/api/customers`, `/api/equipment`, `/api/operators`, `/api/hire-jobs`
- `POST /api/hire-jobs/{id}/transition`
- `POST|DELETE /api/hire-jobs/{id}/assignments...`

Domain JSON uses Laravel API Resources (`{ data: ... }` / paginated `data` + `meta` + `links`).

Frontend configuration:

- `VITE_API_BASE_URL` points at the Nginx/API origin (default `http://localhost:8080`)
- Axios uses `withCredentials: true` and fetches the CSRF cookie before mutating requests

CORS:

- Allowed origins come from `CORS_ALLOWED_ORIGINS`
- Credentials are enabled for SPA cookie authentication
- Production should set explicit frontend origins (never `*` with credentials)

## Database responsibilities

MySQL is the authoritative store for relational domain data.

Laravel defaults plus Sanctum personal access tokens are present, along with the plant-hire domain schema documented in [domain-model.md](domain-model.md):

- customers, equipment, operators
- hire_jobs, equipment_assignments
- compliance_documents (polymorphic, S3-ready metadata)
- hire_job_status_histories

## Authentication direction

**Preferred:** Sanctum first-party SPA cookie/session authentication.

Rationale:

1. Production deployment intends the SPA and API to be first-party.
2. Cookie sessions + CSRF protection are a secure browser default.
3. Simplifies logout/session revocation compared with long-lived frontend tokens.

Sanctum personal access tokens remain available for machine clients if needed.

Configured for local SPA origin:

- `SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173`
- `SESSION_DOMAIN=localhost`
- `bootstrap/app.php` enables `$middleware->statefulApi()`

Login UI is not implemented in this phase.

## Caching, queues, sessions

Drivers are environment-selected:

| Concern | Local default | AWS demo |
|---|---|---|
| Cache | `database` | `redis` (container) |
| Queue | `database` | `redis` (container) |
| Session | `database` | `redis` (container) |
| Files | `local` | `s3` |

## Logging and files

- Local logs write to mounted Laravel storage.
- AWS production uses `LOG_CHANNEL=stderr` plus CloudWatch Agent collection from Docker/json logs.
- Uploads must not rely on container-local disk; production uses private S3 via the EC2 instance role.

## AWS demonstration deployment

See [aws-deployment.md](aws-deployment.md) and [aws-cost-notes.md](aws-cost-notes.md).

Current AWS shape:

- One public EC2 host running production Docker Compose (`nginx`, `backend`, `redis`)
- Private RDS MySQL
- Private S3 uploads bucket
- GitHub Actions OIDC deploy role + SSM Run Command
- Later scaling options (not in this phase): ALB, Auto Scaling, ElastiCache, CloudFront, ACM/Route 53

## Testing strategy

- Backend: PHPUnit feature tests (health + ready + domain relationships)
- Frontend: lint + TypeScript/build validation in CI
- Production compose/CloudFormation validated before release

## Extensibility guidelines

1. Keep controllers thin.
2. Put business operations in dedicated action/service classes.
3. Prefer Eloquent models over premature repository layers.
4. Keep API response envelopes consistent as endpoints grow.
5. Preserve module boundaries that map cleanly to future CakePHP replacement increments.
