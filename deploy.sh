#!/usr/bin/env bash
# =============================================================================
#  KataFit – Deployment (z. B. netcup Webhosting mit SSH-Zugang)
#
#  Ablauf:
#   1. Tests + Code-Style lokal prüfen
#   2. Frontend lokal bauen (Vite → public/build)
#   3. Projekt per SSH (tar-Stream) auf den Server übertragen
#   4. Auf dem Server: composer install, Migrationen, Stammdaten, Caches
#
#  Konfiguration in .deploy.env (nicht einchecken!):
#   DEPLOY_HOST=ssh.example.de
#   DEPLOY_USER=hosting12345
#   DEPLOY_PATH=/var/www/vhosts/example.de/katafit     # Projektwurzel (Document Root → …/public)
#   DEPLOY_PHP=php                                      # z. B. /usr/bin/php83
#   DEPLOY_COMPOSER=composer                            # z. B. "php composer.phar"
#
#  Aufruf:  ./deploy.sh            (vollständig)
#           ./deploy.sh --skip-tests
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")"

SKIP_TESTS=false
[[ "${1:-}" == "--skip-tests" ]] && SKIP_TESTS=true

if [[ ! -f .deploy.env ]]; then
    echo "✗ .deploy.env fehlt. Vorlage siehe Kopf dieser Datei." >&2
    exit 1
fi
# shellcheck disable=SC1091
source .deploy.env
: "${DEPLOY_HOST:?}" "${DEPLOY_USER:?}" "${DEPLOY_PATH:?}"
DEPLOY_PHP="${DEPLOY_PHP:-php}"
DEPLOY_COMPOSER="${DEPLOY_COMPOSER:-composer}"
REMOTE="${DEPLOY_USER}@${DEPLOY_HOST}"

echo "▶ 1/4 Qualitätsprüfung"
if [[ "$SKIP_TESTS" == false ]]; then
    php artisan test
    ./vendor/bin/pint --test
    ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G
fi

echo "▶ 2/4 Frontend bauen"
rm -f public/hot
npm ci
npm run build

echo "▶ 3/4 Dateien übertragen → ${REMOTE}:${DEPLOY_PATH}"
ssh "$REMOTE" "mkdir -p '${DEPLOY_PATH}'"
tar --exclude='./vendor' \
    --exclude='./node_modules' \
    --exclude='./.env' \
    --exclude='./.deploy.env' \
    --exclude='./.git' \
    --exclude='./storage' \
    --exclude='./database/database.sqlite' \
    --exclude='./UI_Mockups' \
    --exclude='./tests' \
    --exclude='./public/hot' \
    -czf - . | ssh "$REMOTE" "tar -xzf - -C '${DEPLOY_PATH}'"

echo "▶ 4/4 Server-Schritte"
ssh "$REMOTE" bash -s <<EOF
set -euo pipefail
cd '${DEPLOY_PATH}'
mkdir -p storage/app/public storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
if [[ ! -f .env ]]; then
    echo "✗ Auf dem Server fehlt .env (APP_ENV=production, APP_DEBUG=false, DB_*, MAIL_*, LEGAL_*)." >&2
    exit 1
fi
${DEPLOY_PHP} artisan down --retry=30 || true
${DEPLOY_COMPOSER} install --no-dev --optimize-autoloader --no-interaction
${DEPLOY_PHP} artisan migrate --force
${DEPLOY_PHP} artisan db:seed --class=EquipmentSeeder --force
${DEPLOY_PHP} artisan db:seed --class=ExerciseSeeder --force
${DEPLOY_PHP} artisan optimize:clear
${DEPLOY_PHP} artisan optimize
${DEPLOY_PHP} artisan queue:restart || true
${DEPLOY_PHP} artisan up
EOF

echo "✓ Deployment abgeschlossen."
echo "  Hinweis: Cronjob auf dem Server einrichten (Queue für E-Mails):"
echo "  * * * * * cd ${DEPLOY_PATH} && ${DEPLOY_PHP} artisan schedule:run >> /dev/null 2>&1"
