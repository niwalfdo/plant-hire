# CloudFormation infrastructure

Single-template AWS demo stack for Plant Hire.

## Template

- `infrastructure.yml` — VPC, EC2, RDS, S3, CloudWatch log groups, runtime IAM, GitHub OIDC deploy role
- `parameters.example.json` — example parameter values (replace `AllowedSshCidr`)

## Create stack

```bash
export AWS_REGION=ap-southeast-2
export STACK_NAME=plant-hire-demo

# Replace AllowedSshCidr with your public IP/32
aws cloudformation deploy \
  --region "${AWS_REGION}" \
  --stack-name "${STACK_NAME}" \
  --template-file infrastructure/cloudformation/infrastructure.yml \
  --parameter-overrides \
    AllowedSshCidr="$(curl -fsS https://checkip.amazonaws.com)/32" \
    InstanceType=t3.small \
    DBInstanceClass=db.t4g.micro \
    GitHubOrgRepo=niwalfdo@19399547/plant-hire@1329317885 \
    GitHubEnvironment=production \
    CreateOIDCProvider=true \
  --capabilities CAPABILITY_NAMED_IAM \
  --no-fail-on-empty-changeset
```

Because `.github/workflows/deploy.yml` uses `environment: production`, the deploy role OIDC `sub` claim is environment-based. This repository also uses GitHub's immutable owner/repo ids in the subject prefix:

```text
repo:niwalfdo@19399547/plant-hire@1329317885:environment:production
```

Do **not** trust the human-readable slug form (`repo:niwalfdo/plant-hire:...`) — AWS will reject it.

Discover the prefix for any repo with:

```bash
gh api /repos/niwalfdo/plant-hire/actions/oidc/customization/sub
```

Workflow triggering still happens only on pushes to `main` (and `workflow_dispatch`). That branch filter is separate from the IAM trust policy.

After changing the trust policy, update the live stack before re-running Deploy:

```bash
aws cloudformation deploy \
  --region ap-southeast-2 \
  --stack-name plant-hire-demo \
  --template-file infrastructure/cloudformation/infrastructure.yml \
  --parameter-overrides \
    GitHubOrgRepo=niwalfdo@19399547/plant-hire@1329317885 \
    GitHubEnvironment=production \
  --capabilities CAPABILITY_NAMED_IAM
```

If your account already has a GitHub OIDC provider:

```bash
EXISTING_OIDC_ARN="$(aws iam list-open-id-connect-providers \
  --query "OpenIDConnectProviderList[?contains(Arn, 'token.actions.githubusercontent.com')].Arn | [0]" \
  --output text)"

aws cloudformation deploy \
  --region "${AWS_REGION}" \
  --stack-name "${STACK_NAME}" \
  --template-file infrastructure/cloudformation/infrastructure.yml \
  --parameter-overrides \
    AllowedSshCidr="$(curl -fsS https://checkip.amazonaws.com)/32" \
    CreateOIDCProvider=false \
    ExistingOIDCProviderArn="${EXISTING_OIDC_ARN}" \
  --capabilities CAPABILITY_NAMED_IAM
```

## One-time APP_KEY

```bash
KEY="$(docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;")"
aws ssm put-parameter \
  --region ap-southeast-2 \
  --name /plant-hire/prod/APP_KEY \
  --type SecureString \
  --value "${KEY}" \
  --overwrite
```

## Useful outputs

```bash
aws cloudformation describe-stacks \
  --stack-name plant-hire-demo \
  --query 'Stacks[0].Outputs' \
  --output table
```

Copy `GitHubDeployRoleArn` into the GitHub Actions secret `AWS_DEPLOY_ROLE_ARN`.

## Delete stack

Empty the uploads bucket first, then:

```bash
aws s3 rm "s3://$(aws cloudformation describe-stacks \
  --stack-name plant-hire-demo \
  --query "Stacks[0].Outputs[?OutputKey=='S3BucketName'].OutputValue" \
  --output text)" --recursive || true

aws cloudformation delete-stack --stack-name plant-hire-demo
aws cloudformation wait stack-delete-complete --stack-name plant-hire-demo
```

See `docs/aws-deployment.md` and `docs/aws-cost-notes.md` for the full guide.
