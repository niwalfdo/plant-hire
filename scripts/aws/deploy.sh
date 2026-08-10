#!/usr/bin/env bash
set -euo pipefail

# Controlled production deployment executed on EC2 (typically via SSM Run Command).
# Expects images already published to GHCR and AWS resources from CloudFormation.

APP_DIR="${APP_DIR:-/opt/plant-hire}"
REGION="${AWS_REGION:-ap-southeast-2}"
STACK_NAME="${STACK_NAME:-plant-hire-demo}"
PARAM_PREFIX="${PARAM_PREFIX:-/plant-hire/prod}"
BACKEND_IMAGE="${BACKEND_IMAGE:?BACKEND_IMAGE is required}"
NGINX_IMAGE="${NGINX_IMAGE:?NGINX_IMAGE is required}"
GHCR_USER="${GHCR_USER:-}"
GHCR_TOKEN="${GHCR_TOKEN:-}"
HEALTH_RETRIES="${HEALTH_RETRIES:-30}"
HEALTH_SLEEP_SECONDS="${HEALTH_SLEEP_SECONDS:-5}"

LOG_FILE="${APP_DIR}/logs/deploy.log"
mkdir -p "${APP_DIR}/logs"
exec > >(tee -a "${LOG_FILE}") 2>&1

log() {
  echo "[deploy $(date -u +%Y-%m-%dT%H:%M:%SZ)] $*"
}

require_cmd() {
  command -v "$1" >/dev/null 2>&1 || {
    echo "Missing required command: $1" >&2
    exit 1
  }
}

require_cmd aws
require_cmd docker
require_cmd jq
require_cmd curl

cd "${APP_DIR}"

log "Resolving CloudFormation outputs from stack ${STACK_NAME}"
outputs_json="$(aws cloudformation describe-stacks \
  --region "${REGION}" \
  --stack-name "${STACK_NAME}" \
  --query 'Stacks[0].Outputs' \
  --output json)"

output_value() {
  local key="$1"
  echo "${outputs_json}" | jq -r --arg k "${key}" '.[] | select(.OutputKey==$k) | .OutputValue'
}

RDS_ENDPOINT="$(output_value RdsEndpoint)"
S3_BUCKET="$(output_value S3BucketName)"
DB_SECRET_ARN="$(output_value DbSecretArn)"
APP_URL="$(output_value ApplicationUrl)"

[[ -n "${RDS_ENDPOINT}" && "${RDS_ENDPOINT}" != "null" ]] || { echo "Missing RdsEndpoint output"; exit 1; }
[[ -n "${S3_BUCKET}" && "${S3_BUCKET}" != "null" ]] || { echo "Missing S3BucketName output"; exit 1; }
[[ -n "${DB_SECRET_ARN}" && "${DB_SECRET_ARN}" != "null" ]] || { echo "Missing DbSecretArn output"; exit 1; }

log "Loading database credentials from Secrets Manager"
db_secret_json="$(aws secretsmanager get-secret-value \
  --region "${REGION}" \
  --secret-id "${DB_SECRET_ARN}" \
  --query SecretString \
  --output text)"

DB_USERNAME="$(echo "${db_secret_json}" | jq -r .username)"
DB_PASSWORD="$(echo "${db_secret_json}" | jq -r .password)"
DB_NAME="$(echo "${db_secret_json}" | jq -r .dbname)"

log "Loading APP_KEY from Parameter Store (${PARAM_PREFIX}/APP_KEY)"
if ! APP_KEY="$(aws ssm get-parameter \
  --region "${REGION}" \
  --name "${PARAM_PREFIX}/APP_KEY" \
  --with-decryption \
  --query 'Parameter.Value' \
  --output text 2>/dev/null)"; then
  echo "APP_KEY not found at ${PARAM_PREFIX}/APP_KEY."
  echo "Create it once before deploying, e.g.:"
  echo "  KEY=\$(docker run --rm php:8.4-cli php -r \"echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;\")"
  echo "  aws ssm put-parameter --name ${PARAM_PREFIX}/APP_KEY --value \"\$KEY\" --type SecureString --overwrite"
  exit 1
fi

if [[ -n "${GHCR_USER}" && -n "${GHCR_TOKEN}" ]]; then
  log "Authenticating to GHCR"
  echo "${GHCR_TOKEN}" | docker login ghcr.io -u "${GHCR_USER}" --password-stdin
fi

log "Writing compose files"
cat > docker-compose.prod.yml <<'COMPOSE'
services:
  nginx:
    image: ${NGINX_IMAGE}
    container_name: plant-hire-nginx
    ports:
      - "80:80"
    depends_on:
      backend:
        condition: service_healthy
    networks:
      - plant-hire
    restart: unless-stopped
    logging:
      driver: json-file
      options:
        max-size: "10m"
        max-file: "3"

  backend:
    image: ${BACKEND_IMAGE}
    container_name: plant-hire-backend
    env_file:
      - .env.production
    environment:
      APP_ENV: production
      APP_DEBUG: "false"
      LOG_CHANNEL: stderr
      LOG_LEVEL: info
      DB_CONNECTION: mysql
      DB_PORT: 3306
      REDIS_HOST: redis
      REDIS_PORT: 6379
      CACHE_STORE: redis
      SESSION_DRIVER: redis
      QUEUE_CONNECTION: redis
      FILESYSTEM_DISK: s3
      AWS_USE_PATH_STYLE_ENDPOINT: "false"
    depends_on:
      redis:
        condition: service_healthy
    healthcheck:
      test: ["CMD-SHELL", "php -r 'exit(@fsockopen(\"127.0.0.1\", 9000) ? 0 : 1);'"]
      interval: 10s
      timeout: 5s
      retries: 5
      start_period: 20s
    networks:
      - plant-hire
    restart: unless-stopped
    logging:
      driver: json-file
      options:
        max-size: "10m"
        max-file: "3"

  redis:
    image: redis:7.4-alpine
    container_name: plant-hire-redis
    command: ["redis-server", "--appendonly", "yes"]
    volumes:
      - redis_data:/data
    healthcheck:
      test: ["CMD", "redis-cli", "ping"]
      interval: 10s
      timeout: 5s
      retries: 5
    networks:
      - plant-hire
    restart: unless-stopped

networks:
  plant-hire:
    driver: bridge
    name: plant-hire-prod

volumes:
  redis_data:
COMPOSE

log "Writing .env.production"
cat > .env.production <<EOF
APP_NAME="Plant Hire Demo"
APP_ENV=production
APP_KEY=${APP_KEY}
APP_DEBUG=false
APP_URL=${APP_URL}

LOG_CHANNEL=stderr
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=${RDS_ENDPOINT}
DB_PORT=3306
DB_DATABASE=${DB_NAME}
DB_USERNAME=${DB_USERNAME}
DB_PASSWORD=${DB_PASSWORD}

SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=

CACHE_STORE=redis
QUEUE_CONNECTION=redis

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

FILESYSTEM_DISK=s3
AWS_DEFAULT_REGION=${REGION}
AWS_BUCKET=${S3_BUCKET}
AWS_USE_PATH_STYLE_ENDPOINT=false

MAIL_MAILER=log
EOF

chmod 600 .env.production

export BACKEND_IMAGE NGINX_IMAGE

log "Pulling images"
docker compose -f docker-compose.prod.yml pull

log "Starting containers"
docker compose -f docker-compose.prod.yml up -d --remove-orphans

log "Waiting for backend container health"
for ((i=1; i<=HEALTH_RETRIES; i++)); do
  if docker compose -f docker-compose.prod.yml ps backend | grep -qi healthy; then
    break
  fi
  if [[ "${i}" -eq "${HEALTH_RETRIES}" ]]; then
    echo "Backend container did not become healthy" >&2
    docker compose -f docker-compose.prod.yml logs --tail=100 backend || true
    exit 1
  fi
  sleep "${HEALTH_SLEEP_SECONDS}"
done

log "Running Laravel migrations"
docker compose -f docker-compose.prod.yml exec -T backend php artisan migrate --force

log "Caching Laravel config/routes/views"
docker compose -f docker-compose.prod.yml exec -T backend php artisan config:cache
docker compose -f docker-compose.prod.yml exec -T backend php artisan route:cache
docker compose -f docker-compose.prod.yml exec -T backend php artisan view:cache

log "Checking readiness endpoint"
for ((i=1; i<=HEALTH_RETRIES; i++)); do
  if curl -fsS "http://127.0.0.1/api/ready" | tee /tmp/ready.json | grep -q '"status":"ready"'; then
    log "Deployment successful"
    cat /tmp/ready.json
    exit 0
  fi
  sleep "${HEALTH_SLEEP_SECONDS}"
done

echo "Readiness check failed" >&2
docker compose -f docker-compose.prod.yml ps || true
docker compose -f docker-compose.prod.yml logs --tail=100 || true
exit 1
