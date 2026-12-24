FROM node:24-bookworm-slim

COPY start.sh /usr/local/bin/start-vite

ENV HOME=/tmp \
    npm_config_cache=/tmp/.npm \
    npm_config_update_notifier=false

WORKDIR /app
CMD ["sh", "/usr/local/bin/start-vite"]
