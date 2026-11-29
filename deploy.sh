#!/usr/bin/env bash
# Deploy Hide Tracker to DreamHost shared hosting.
#   ./deploy.sh setup   one-time: composer, .env, storage dirs, PHP upload limits
#   ./deploy.sh         build, test, upload, migrate
set -euo pipefail

HOST="${DEPLOY_HOST:-maelstream}"          # ssh alias from ~/.ssh/config
DIR="${DEPLOY_DIR:-hides.mael.stream}"     # app root in the remote home dir; web dir = $DIR/public
PHP="/usr/local/php84/bin/php"             # server CLI default is older; Laravel 13 needs 8.3+
COMPOSER="$PHP \$HOME/bin/composer.phar"

cd "$(dirname "$0")"

remote() { ssh "$HOST" "cd $DIR && $*"; }

upload() {
    rsync -az --delete --include=/.env.production.example --exclude-from=.deployignore ./ "$HOST:$DIR/"
    # Local umask makes files 640/750; Apache needs to read them. Skip .env, storage and symlinks.
    remote "find . \\( -path ./storage -o -path ./.env \\) -prune -o \\( -type d -o -type f \\) -exec chmod go+rX {} +"
}

if [[ "${1:-}" == "setup" ]]; then
    ssh "$HOST" "mkdir -p \$HOME/bin $DIR"
    ssh "$HOST" "[ -f \$HOME/bin/composer.phar ] || (cd \$HOME/bin && curl -sS https://getcomposer.org/installer | $PHP)"
    upload
    remote "mkdir -p storage/app/photos storage/app/private storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache"
    remote "[ -f .env ] || cp .env.production.example .env"
    remote "$COMPOSER install --no-dev --optimize-autoloader --no-interaction"
    remote "grep -q '^APP_KEY=base64' .env || $PHP artisan key:generate --force"
    # Allow full-size phone photos (resized server-side after upload).
    # Append below DreamHost's managed section; never overwrite the file.
    ssh "$HOST" "mkdir -p \$HOME/.php/8.4 && touch \$HOME/.php/8.4/phprc && (grep -q '^upload_max_filesize' \$HOME/.php/8.4/phprc || printf '\n; Hide Tracker: allow full-size phone photos\nupload_max_filesize = 25M\npost_max_size = 30M\nmemory_limit = 256M\n' >> \$HOME/.php/8.4/phprc)"
    echo
    echo "Next: ssh $HOST, edit $DIR/.env with the MySQL host/name/user/password, then run ./deploy.sh"
    echo "Then create the login:  ssh -t $HOST 'cd $DIR && $PHP artisan shop:login'"
    exit 0
fi

echo "→ Building assets"
npm run build >/dev/null

echo "→ Running tests"
php artisan test

echo "→ Uploading"
upload

echo "→ Installing dependencies & migrating"
remote "$COMPOSER install --no-dev --optimize-autoloader --no-interaction --quiet"
remote "$PHP artisan migrate --force"
remote "$PHP artisan optimize"

# Record what's deployed (shown at the bottom of Settings). Written last, so a failed deploy doesn't claim success.
COMMIT="$(git rev-parse --short HEAD)"
if [[ -n "$(git status --porcelain)" ]]; then
    COMMIT="$COMMIT+changes"
    echo "  (note: deploying uncommitted changes; version shows as $COMMIT)"
fi
VERSION_FILE="$(mktemp)"
printf '{"commit":"%s","deployed_at":"%s"}\n' "$COMMIT" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" > "$VERSION_FILE"
rsync -q "$VERSION_FILE" "$HOST:$DIR/storage/app/deploy.json"
/bin/rm -f "$VERSION_FILE"

echo "✓ Deployed $COMMIT to https://hides.mael.stream"
