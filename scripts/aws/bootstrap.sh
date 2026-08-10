#!/usr/bin/env bash
set -euo pipefail

# EC2 user-data bootstrap for Plant Hire demo (Amazon Linux 2023).
# Idempotent enough for instance replacement; does not embed secrets.

APP_DIR="${APP_DIR:-/opt/plant-hire}"
REGION="${AWS_REGION:-ap-southeast-2}"
CW_CONFIG="/opt/aws/amazon-cloudwatch-agent/etc/amazon-cloudwatch-agent.json"

log() {
  echo "[bootstrap $(date -u +%Y-%m-%dT%H:%M:%SZ)] $*"
}

log "Updating packages"
dnf update -y

log "Installing base packages"
dnf install -y \
  docker \
  amazon-cloudwatch-agent \
  jq \
  unzip \
  curl-minimal

log "Enabling Docker"
systemctl enable docker
systemctl start docker
usermod -aG docker ec2-user || true

log "Installing Docker Compose plugin"
mkdir -p /usr/local/lib/docker/cli-plugins
COMPOSE_VERSION="v2.32.4"
curl -fsSL "https://github.com/docker/compose/releases/download/${COMPOSE_VERSION}/docker-compose-linux-x86_64" \
  -o /usr/local/lib/docker/cli-plugins/docker-compose
chmod +x /usr/local/lib/docker/cli-plugins/docker-compose
ln -sfn /usr/local/lib/docker/cli-plugins/docker-compose /usr/local/bin/docker-compose

log "Preparing application directory ${APP_DIR}"
mkdir -p "${APP_DIR}"
chown -R ec2-user:ec2-user "${APP_DIR}"

log "Writing CloudWatch agent config"
mkdir -p "$(dirname "${CW_CONFIG}")"
cat > "${CW_CONFIG}" <<EOF
{
  "agent": {
    "metrics_collection_interval": 60,
    "region": "${REGION}",
    "logfile": "/opt/aws/amazon-cloudwatch-agent/logs/amazon-cloudwatch-agent.log"
  },
  "logs": {
    "logs_collected": {
      "files": {
        "collect_list": [
          {
            "file_path": "/var/lib/docker/containers/*/*-json.log",
            "log_group_name": "/plant-hire/ec2/docker",
            "log_stream_name": "{instance_id}/docker",
            "retention_in_days": 7
          },
          {
            "file_path": "/var/log/cloud-init-output.log",
            "log_group_name": "/plant-hire/ec2/bootstrap",
            "log_stream_name": "{instance_id}/cloud-init",
            "retention_in_days": 7
          },
          {
            "file_path": "${APP_DIR}/logs/deploy.log",
            "log_group_name": "/plant-hire/ec2/deploy",
            "log_stream_name": "{instance_id}/deploy",
            "retention_in_days": 7
          }
        ]
      }
    }
  }
}
EOF

log "Starting CloudWatch agent"
/opt/aws/amazon-cloudwatch-agent/bin/amazon-cloudwatch-agent-ctl \
  -a fetch-config \
  -m ec2 \
  -c "file:${CW_CONFIG}" \
  -s || log "CloudWatch agent configuration deferred (role may still be propagating)"

mkdir -p "${APP_DIR}/logs"
touch "${APP_DIR}/logs/deploy.log"
chown -R ec2-user:ec2-user "${APP_DIR}"

log "Bootstrap complete"
