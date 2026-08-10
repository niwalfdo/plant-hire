# AWS cost notes (temporary demo)

This stack is intentionally small and single-AZ. Delete it after interviews/demos.

## Resources that incur cost

| Resource | Why it costs | Approx guidance |
|---|---|---|
| EC2 `t3.small` | Compute + public IP/egress | Largest ongoing compute cost |
| EBS gp3 20 GB | Root volume | Low |
| RDS MySQL `db.t4g.micro` + 20 GB gp3 | Database hours + storage | Often the second-largest cost |
| Secrets Manager secret | Per-secret monthly fee | Low but non-zero |
| S3 | Storage + requests | Near-zero for demo uploads |
| CloudWatch Logs | Ingestion + retention (7 days) | Low if log volume stays modest |
| Data transfer | Egress from EC2 | Depends on testing traffic |

## Intentionally omitted (to reduce cost/complexity)

- NAT Gateway (expensive for a demo)
- Application Load Balancer
- Multi-AZ RDS
- ElastiCache
- CloudFront
- Auto Scaling / multiple EC2 instances
- ECR (using GHCR instead)

## Shutdown / decommission checklist

1. Disable or pause the GitHub `production` environment / deploy workflow if desired.
2. Empty the uploads S3 bucket.
3. Delete the CloudFormation stack (`plant-hire-demo`).
4. Confirm RDS instance, EC2 instance, security groups, and log groups are gone.
5. Delete `/plant-hire/prod/APP_KEY` from Parameter Store if no longer needed.
6. Review Secrets Manager for leftover DB secrets (normally deleted with the stack).
7. Optionally delete GHCR package versions that are no longer required.

## Cost control tips

- Stop/delete the stack when not demonstrating.
- Prefer `t3.micro` only if Docker builds/runtime remain comfortable; `t3.small` is safer for compose + images.
- Keep CloudWatch retention at 7 days.
- Do not enable Multi-AZ, ALB, or NAT “just in case”.
