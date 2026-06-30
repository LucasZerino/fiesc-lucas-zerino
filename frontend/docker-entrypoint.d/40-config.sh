#!/bin/sh
# Gera o config.js do frontend injetando a URL da API a partir do ambiente.
set -e

: "${API_BASE_URL:=http://localhost:8000}"

cat > /usr/share/nginx/html/config.js <<EOF
window.APP_CONFIG = {
  API_BASE_URL: "${API_BASE_URL}"
};
EOF

echo "[frontend] config.js gerado com API_BASE_URL=${API_BASE_URL}"
