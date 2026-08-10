# syntax=docker/dockerfile:1

# Development Node image for Vue/Vite.
# A future production multi-stage build can add a builder + nginx/static stage.

FROM node:22-bookworm-slim AS development

WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends git \
    && rm -rf /var/lib/apt/lists/*

COPY docker/frontend/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 5173

# Entrypoint starts as root to fix volume permissions, then drops to node.
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0", "--port", "5173"]
