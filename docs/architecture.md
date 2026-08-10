# Architecture

## Purpose

This document describes the system architecture for the Plant Hire Management System demo. The goal is a clean, migration-friendly Laravel/Vue platform that can later replace modules from a legacy CakePHP application without requiring a big-bang rewrite.

## System components

| Component | Responsibility |
|---|---|
| Vue 3 SPA (`frontend/`) | User interface, client-side routing/state, API consumption |
| Laravel 13 API on PHP 8.4 (`backend/`) | Business rules, persistence, authentication, REST endpoints |
| Nginx | Reverse proxy / PHP request entrypoint |
| PHP-FPM | Executes Laravel |
| MySQL 8 | System of record |
| Redis | Prepared for cache, queues, and sessions |
| Mailpit | Local email capture/testing |
| GitHub Actions | CI quality gates |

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

Current public endpoint:

- `GET /api/health`

Response shape:

```json
{
  "status": "ok",
  "service": "plant-hire-api",
  "checks": {
    "database": "ok"
  }
}
```

Frontend configuration:

- `VITE_API_BASE_URL` points at the Nginx/API origin (default `http://localhost:8080`)
- Axios uses `withCredentials: true` to support future Sanctum cookie auth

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

| Concern | Local default | Future option |
|---|---|---|
| Cache | `database` | `redis` / ElastiCache |
| Queue | `database` | `redis` / SQS |
| Session | `database` | `redis` |
| Files | `local` | `s3` |

Redis is provisioned now so switching later is configuration, not infrastructure invention.

## Logging and files

- Local logs write to mounted Laravel storage.
- For AWS, prefer `LOG_CHANNEL=stderr` (or structured stdout) and CloudWatch agent/sidecar collection.
- Do not treat container-local disk as durable storage for uploads.
- Laravel filesystem disks should switch to S3 in production via env vars (`FILESYSTEM_DISK`, `AWS_*`).

## Future AWS deployment considerations

Target shape:

- EC2 (or later ECS) running Nginx + PHP-FPM + built Vue assets
- RDS MySQL
- S3 for uploads
- CloudWatch for logs/metrics
- Later: ALB, Auto Scaling, ElastiCache, CloudFront, Route 53, ACM

Constraints already respected:

- No hard-coded infrastructure addresses
- Compose service names (`mysql`, `redis`, `mailpit`) are local-only and overridden by env in other environments
- Secrets stay outside images
- CI is separate from deploy so production release can be added as an independent workflow

## Testing strategy

- Backend: PHPUnit feature tests (health endpoint covered)
- Frontend: lint + TypeScript/build validation in CI
- Domain characterisation tests will be added when modelling legacy behaviour

## Extensibility guidelines

1. Keep controllers thin.
2. Put business operations in dedicated action/service classes.
3. Prefer Eloquent models over premature repository layers.
4. Keep API response envelopes consistent as endpoints grow.
5. Preserve module boundaries that map cleanly to future CakePHP replacement increments.
