# AWS deployment guide

Temporary demonstration deployment for the Plant Hire Management System in `ap-southeast-2`.

## Architecture

```mermaid
flowchart TB
  Internet((Internet)) --> EC2

  subgraph aws [AWS ap-southeast-2]
    subgraph vpc [VPC 10.20.0.0/16]
      subgraph public [Public subnet 10.20.1.0/24]
        EC2[EC2 Amazon Linux + Docker]
      end
      subgraph private [Private DB subnets]
        RDS[(RDS MySQL)]
      end
      EC2 -->|3306 SG restricted| RDS
    end

    S3[(S3 private uploads)]
    CW[CloudWatch Logs]
    SM[Secrets Manager DB secret]
    SSM[SSM Parameter Store APP_KEY]

    EC2 --> S3
    EC2 --> CW
    EC2 --> SM
    EC2 --> SSM
  end

  GH[GitHub Actions main] -->|OIDC| DeployRole[GitHubDeployRole]
  DeployRole -->|SSM Run Command| EC2
  GH -->|push images| GHCR[ghcr.io]
  EC2 -->|docker pull| GHCR
```

## Local development vs AWS demo

| Concern | Local Docker Compose | AWS demo |
|---|---|---|
| App entry | Nginx `:8080` + Vite `:5173` | Nginx `:80` serves SPA + `/api` |
| Database | MySQL container | Private RDS MySQL |
| Redis | Container | Container on EC2 |
| Mail | Mailpit | `MAIL_MAILER=log` |
| Uploads | Local disk | Private S3 via instance role |
| Auth to AWS | N/A | EC2 instance role + GitHub OIDC |

## Prerequisites

- AWS account with admin rights for initial stack create
- AWS CLI v2 configured for `ap-southeast-2`
- Docker (to generate Laravel `APP_KEY` conveniently)
- GitHub repo `niwalfdo/plant-hire`
- GitHub Environment named `production` with secret `AWS_DEPLOY_ROLE_ARN`

## Create infrastructure

Validate:

```bash
aws cloudformation validate-template \
  --region ap-southeast-2 \
  --template-body file://infrastructure/cloudformation/infrastructure.yml
```

Deploy:

```bash
aws cloudformation deploy \
  --region ap-southeast-2 \
  --stack-name plant-hire-demo \
  --template-file infrastructure/cloudformation/infrastructure.yml \
  --parameter-overrides \
    AllowedSshCidr="$(curl -fsS https://checkip.amazonaws.com)/32" \
    InstanceType=t3.small \
    CreateOIDCProvider=true \
  --capabilities CAPABILITY_NAMED_IAM
```

Create APP_KEY once:

```bash
KEY="$(docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;")"
aws ssm put-parameter \
  --region ap-southeast-2 \
  --name /plant-hire/prod/APP_KEY \
  --type SecureString \
  --value "${KEY}" \
  --overwrite
```

## GitHub OIDC

CloudFormation creates (or reuses) the GitHub OIDC provider and `GitHubDeployRole`.

The deploy job in `.github/workflows/deploy.yml` uses:

```yaml
environment: production
```

GitHub therefore issues an OIDC subject claim of the form:

```text
repo:niwalfdo@19399547/plant-hire@1329317885:environment:production
```

Notes:

- The job uses an **environment** claim (`:environment:production`), not a branch claim (`:ref:refs/heads/main`).
- This repository's OIDC subject prefix includes **immutable owner/repo ids** (`niwalfdo@19399547/plant-hire@1329317885`), not only the human-readable slug `niwalfdo/plant-hire`.
- Confirm with: `gh api /repos/niwalfdo/plant-hire/actions/oidc/customization/sub`

The IAM trust policy matches that claim exactly (audience `sts.amazonaws.com` plus the environment `sub`).

Two separate controls still apply:

| Control | Where | Purpose |
|---|---|---|
| Workflow trigger | `on.push.branches: [main]` in `deploy.yml` | Only run deploy after `main` updates (or manual dispatch) |
| OIDC trust | CloudFormation `GitHubDeployRole` | Only the GitHub Environment `production` may assume the role |

Why OIDC instead of access keys:

- short-lived credentials
- no long-lived secrets in GitHub
- repository- and environment-scoped trust

Set GitHub Actions secret:

```text
AWS_DEPLOY_ROLE_ARN=<GitHubDeployRoleArn output>
```

in Environment `production`.

After changing the trust policy in CloudFormation, update the stack so IAM picks up the new condition before re-running deploy.

## Runtime IAM (EC2)

`Ec2RuntimeRole` can:

- use SSM Session Manager
- write CloudWatch logs via agent policy
- read/write only the uploads bucket
- read DB secret
- read `/plant-hire/prod/*` parameters
- describe its CloudFormation stack

It cannot deploy infrastructure or assume broad admin rights.

## Deployment pipeline

```text
feature branch -> PR -> ci.yml
                 |
                 v
              merge to main
                 |
                 v
              ci.yml
                 |
                 v
             deploy.yml
                 |
                 +-> build/push GHCR images
                 +-> OIDC assume GitHubDeployRole
                 +-> SSM Run Command on EC2
                 +-> migrate + optimise + /api/ready check
```

Images (repo-scoped GHCR names for reliable `GITHUB_TOKEN` package permissions):

```text
ghcr.io/niwalfdo/plant-hire/backend:<git-sha>
ghcr.io/niwalfdo/plant-hire/nginx:<git-sha>
```

Tradeoff: GHCR was chosen over ECR to avoid an extra AWS registry service while still using immutable SHA tags and OIDC-friendly CI. Provenance/SBOM attestations are disabled in the deploy workflow because GHCR frequently returns `denied` when pushing those attestation manifests.

The SSM step embeds `scripts/aws/deploy.sh` from the Actions checkout (base64) instead of curling the GitHub Contents API on the instance. Passing `GITHUB_TOKEN` as a Bearer header from EC2 was returning HTTP 401.

## RDS

- private subnets only
- SG allows `3306` only from EC2 SG
- credentials in Secrets Manager
- single-AZ, deletion protection off for demo teardown

## S3

- private bucket, Block Public Access on
- SSE-S3 encryption
- Laravel `FILESYSTEM_DISK=s3` with instance-role credentials (no static keys)

## Troubleshooting

```bash
# SSM shell
aws ssm start-session --target <EC2InstanceId>

# Containers
cd /opt/plant-hire
docker compose -f docker-compose.prod.yml ps
docker compose -f docker-compose.prod.yml logs --tail=100 backend

# App probes
curl -fsS http://127.0.0.1/api/health
curl -fsS http://127.0.0.1/api/ready

# CloudWatch
aws logs tail /plant-hire/ec2/deploy --follow
aws logs tail /plant-hire/ec2/docker --follow

# RDS connectivity from EC2
docker compose -f docker-compose.prod.yml exec backend php artisan migrate:status
```

## Teardown

See `docs/aws-cost-notes.md` and `infrastructure/cloudformation/README.md`.

```bash
# Empty bucket then delete stack
aws cloudformation delete-stack --stack-name plant-hire-demo
aws cloudformation wait stack-delete-complete --stack-name plant-hire-demo
```
