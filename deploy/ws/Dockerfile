# Razgovor uzivo (WebSocket) za SOSCLE; vidi server.js.
FROM node:22-alpine
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --omit=dev --ignore-scripts --no-audit --no-fund && npm cache clean --force
COPY server.js ./
USER node
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=3s CMD wget -qO- http://127.0.0.1:8080/zdravlje >/dev/null || exit 1
CMD ["node", "server.js"]
