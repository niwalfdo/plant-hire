# Domain Model

This document describes the plant-hire domain schema introduced after the infrastructure phase.

No proprietary legacy schema was copied. The model is intentionally conventional and migration-friendly.

## Entity overview

```mermaid
erDiagram
  users ||--o{ hire_jobs : creates
  customers ||--o{ hire_jobs : books
  hire_jobs ||--o{ equipment_assignments : includes
  hire_jobs ||--o{ hire_job_status_histories : tracks
  equipment ||--o{ equipment_assignments : assigned
  operators ||--o{ equipment_assignments : crewed
  customers ||--o{ compliance_documents : "morph"
  equipment ||--o{ compliance_documents : "morph"
  operators ||--o{ compliance_documents : "morph"
  hire_jobs ||--o{ compliance_documents : "morph"
  users ||--o{ compliance_documents : uploads
```

## Tables

| Table | Purpose |
|---|---|
| `customers` | Hiring companies / accounts |
| `equipment` | Plant assets available for hire |
| `operators` | Crew who can be assigned to plant |
| `hire_jobs` | Hire engagement for a customer/site |
| `equipment_assignments` | Plant (+ optional operator) allocated to a hire job |
| `compliance_documents` | Polymorphic compliance/file metadata (S3-ready paths) |
| `hire_job_status_histories` | Append-only status transition log |

## Status enums

- `CustomerStatus`: active, inactive, archived
- `EquipmentStatus`: available, on_hire, maintenance, retired
- `OperatorStatus`: active, inactive, on_leave
- `HireJobStatus`: draft, quoted, confirmed, in_progress, completed, cancelled
- `AssignmentStatus`: scheduled, active, completed, cancelled
- `ComplianceDocumentType`: insurance, induction, licence, inspection, certification, other
- `ComplianceDocumentStatus`: valid, expired, revoked

## Design decisions

1. **Soft deletes** on durable masters (`customers`, `equipment`, `operators`, `hire_jobs`, `compliance_documents`) to support recovery and historical references.
2. **Polymorphic compliance documents** so the same storage model works for customers, equipment, operators, and hire jobs.
3. **File metadata only** in DB (`disk`, `path`, mime/size). Binary content stays on filesystem/S3 — never in MySQL.
4. **Status history observer** on `HireJob` records create/update transitions automatically.
5. **Restrict deletes** from customers/equipment that still have dependent hire/assignment rows, to avoid accidental destructive cascades.
6. **No repositories** yet — Eloquent models are sufficient until query complexity justifies extraction.

## Application layer (implemented)

- Sanctum SPA login/logout + authenticated REST resources
- CRUD for customers, equipment, operators, hire jobs
- Hire-job status transitions with allowed-path validation
- Equipment assignments on hire jobs (marks plant `on_hire`)
- Vue management UI: dashboard, lists, forms, hire-job detail workflow

## What is intentionally not included yet

- Fine-grained authorisation policies / roles
- Overlap-prevention business rules for assignments
- Billing/invoicing
- Compliance document upload UI

## Seeding

```bash
make migrate
make seed
# or
docker compose exec -u app backend php artisan migrate:fresh --seed
```

Demo login user created by `DemoSeeder`:

- email: `demo@plant-hire.local`
- password: `password`
