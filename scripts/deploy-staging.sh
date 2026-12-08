#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

COMPOSE=(docker compose -f docker-compose.yml -f docker-compose.staging.yml)

ensure_bin_console() {
  if [[ -f bin/console ]]; then
    return 0
  fi

  echo "==> Crear bin/console (no está en Git)"
  mkdir -p bin
  cat > bin/console << 'EOF'
#!/usr/bin/env php
<?php

use App\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;

if (!is_file(dirname(__DIR__).'/vendor/autoload_runtime.php')) {
    throw new LogicException('Symfony Runtime is missing. Run "composer require symfony/runtime".');
}

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return function (array $context): Application {
    $kernel = new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
    return new Application($kernel);
};
EOF
  chmod +x bin/console
}

# True if KEY=non-empty in .env (ignora comentarios y valores vacíos).
env_key_set() {
  local key="$1"
  grep -E "^${key}=.+" .env 2>/dev/null | grep -vqE "^${key}=[[:space:]]*$"
}

require_crypto_keys() {
  local missing=0
  if ! env_key_set DOCUMENT_ENCRYPTION_KEY; then
    echo "ERROR: falta DOCUMENT_ENCRYPTION_KEY en .env (KEK vault ficheros)."
    missing=1
  fi
  if ! env_key_set SEARCH_INDEX_KEY; then
    echo "ERROR: falta SEARCH_INDEX_KEY en .env (HMAC access_token / PII)."
    missing=1
  fi
  if [[ "$missing" -eq 1 ]]; then
    echo
    echo "Generar (en el VPS, sin commitear):"
    echo "  docker compose -f docker-compose.yml -f docker-compose.staging.yml exec -T php \\"
    echo "    php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'"
    echo "Añadir DOCUMENT_ENCRYPTION_KEY y SEARCH_INDEX_KEY al .env, reiniciar php, y re-ejecutar."
    echo "Guía: docs/guides/PROD_HYGIENE_CHECKLIST.md · docs/guides/BACKUP_RESTORE.md"
    exit 1
  fi
}

if [[ ! -f .env ]]; then
  echo "Falta .env. Copia .env.example y configura secretos:"
  echo "  cp .env.example .env && nano .env"
  exit 1
fi

echo "==> Comprobar claves de cifrado (ADR-013 / ADR-014)"
require_crypto_keys

echo "==> Build frontend"
cd frontend
npm ci
VITE_API_BASE_URL= npm run build
cd "$ROOT_DIR"

echo "==> Build PHP image"
"${COMPOSE[@]}" build php

echo "==> Start services"
"${COMPOSE[@]}" up -d postgres mailpit mercure php nginx

echo "==> Composer + Symfony"
ensure_bin_console
"${COMPOSE[@]}" exec -T php composer install --no-dev --optimize-autoloader --no-scripts
ensure_bin_console
"${COMPOSE[@]}" exec -T php composer install --no-dev --optimize-autoloader
if [[ ! -f config/jwt/private.pem ]]; then
  "${COMPOSE[@]}" exec -T php php bin/console lexik:jwt:generate-keypair
fi
"${COMPOSE[@]}" exec -T php php bin/console doctrine:migrations:migrate --no-interaction
"${COMPOSE[@]}" exec -T php php bin/console cache:clear --env=prod

echo "==> Cifrar ficheros existentes en var/ (idempotente)"
"${COMPOSE[@]}" exec -T php php bin/console app:crypto:migrate-files

# Deploy/cache como root: php-fpm (www-data) necesita escribir en storage y var
echo "==> Permisos escritura (www-data)"
"${COMPOSE[@]}" exec -T php sh -c \
  'mkdir -p /app/public/storage/despacho \
            /app/var/cache/prod/doctrine/orm/Proxies /app/var/log \
            /app/var/clientes /app/var/expedientes /app/var/gastos \
            /app/var/documentos/convertidos /app/var/rate_limit \
   && chown -R www-data:www-data \
        /app/public/storage \
        /app/var/cache /app/var/log \
        /app/var/clientes /app/var/expedientes /app/var/gastos \
        /app/var/documentos /app/var/rate_limit \
   && chmod -R ug+rwX \
        /app/public/storage \
        /app/var/cache /app/var/log \
        /app/var/clientes /app/var/expedientes /app/var/gastos \
        /app/var/documentos /app/var/rate_limit'

echo "==> Health check"
curl -sS -o /tmp/bufete-health.json -w "HTTP %{http_code}\n" \
  https://app.martamelianguerraabogados.com/health \
  || curl -sS -o /tmp/bufete-health.json -w "HTTP %{http_code}\n" http://127.0.0.1:8088/health \
  || true
if [[ -f /tmp/bufete-health.json ]]; then
  cat /tmp/bufete-health.json
  echo
fi

echo "==> Done"
echo "App:     https://app.martamelianguerraabogados.com"
echo "Health:  https://app.martamelianguerraabogados.com/health"
echo "Mailpit: http://$(hostname -I | awk '{print $1}'):8025"
echo "Nginx local (detrás de Caddy): http://127.0.0.1:8088"
echo
echo "Post-deploy: usuario ROLE_ADMIN para config despacho/DSAR; checklist docs/guides/PROD_HYGIENE_CHECKLIST.md"
