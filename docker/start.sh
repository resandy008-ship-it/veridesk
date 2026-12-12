#!/bin/sh
set -e

# The disk on the free plan is wiped on every deploy, so each boot builds a fresh demo database.
export APP_KEY="${APP_KEY:-base64:$(head -c 32 /dev/urandom | base64)}"
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"

touch database/database.sqlite
php artisan migrate --force --seed
php artisan optimize

# The demo University Registrar API, reachable only from inside the container.
(cd registrar-api && php -S 127.0.0.1:8001 index.php) >/dev/null 2>&1 &

# The agent worker; restarted if it ever exits.
(while true; do php artisan queue:work --timeout=600 --tries=1 --sleep=1 || true; sleep 2; done) &

# A fresh database has no evaluation yet: measure one, so judges never see an empty Evaluation page.
php artisan veridesk:evaluate-if-empty

# Free instances sleep after 15 idle minutes, and GitHub's scheduled ping proved unreliable,
# so the app pings its own public address (through Render's proxy, which counts as a visit).
if [ -n "$RENDER_EXTERNAL_URL" ]; then
    (while true; do sleep 600; php -r "@file_get_contents(getenv('RENDER_EXTERNAL_URL').'/up');"; done) &
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT}" --no-reload
