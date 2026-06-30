FROM nginx:1.27-alpine

# Configuração do nginx
COPY nginx.conf /etc/nginx/conf.d/default.conf

# Arquivos estáticos do frontend
COPY public/ /usr/share/nginx/html/

# Gera o config.js a partir das variáveis de ambiente (API_BASE_URL) no boot.
# A imagem nginx executa scripts de /docker-entrypoint.d/ antes de iniciar.
COPY docker-entrypoint.d/40-config.sh /docker-entrypoint.d/40-config.sh
RUN chmod +x /docker-entrypoint.d/40-config.sh

EXPOSE 80
