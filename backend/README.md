# Backend

Laravel 13 REST API for the Plant Hire Management System demo.

Stack highlights:

- PHP 8.4
- Laravel Sanctum (first-party SPA cookie authentication preferred)
- MySQL via Eloquent
- Redis-ready configuration
- PHPUnit feature tests
- Laravel Pint

Key local endpoints:

- `GET /api/health`
- Laravel framework health probe: `GET /up`

Prefer Docker from the repository root:

```bash
make up
make composer-install
make migrate
make test
```
