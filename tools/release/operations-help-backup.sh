#!/usr/bin/env bash
# Prepared only; execute after joint READY. Never applies source or seeds content.
set +x
set -euo pipefail
umask 077
stage=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd -P)
backup=/srv/backups/sitewidget/shopsbox-operations-help-5c857a6
test "$(id -u)" = 0
test ! -e "$backup"
python3 "$stage/tools/release/operations-help-source.py" check
profile=/srv/apps/sitewidget/runtime/private/shopsbox-owner-help.json
test "$(realpath -- "$profile")" = "$profile"
test "$(stat -c '%u:%g:%a' -- "$profile")" = 0:33:640
mkdir -m700 "$backup"
cp --preserve=mode,ownership,timestamps "$profile" "$backup/profile.before.json"
chmod 600 "$backup/profile.before.json"
sha256sum "$profile" /srv/apps/sitewidget/.env /srv/apps/sitewidget/runtime/private/help-gateway-credentials.json /srv/apps/shopsbox/backend/var/private/sitewidget-help-token > "$backup/protected-files.before.sha256"
database=$(docker exec projects-sitewidget-1 php -r 'require "/var/www/sitewidget/vendor/autoload.php"; Dotenv\Dotenv::createImmutable("/var/www/sitewidget")->load(); echo $_ENV["DB_NAME"];')
docker exec -u postgres projects-postgres-1 pg_dump -Fc --dbname "$database" > "$backup/database.dump"
test -s "$backup/database.dump"
docker exec -i -u postgres projects-postgres-1 pg_restore --list < "$backup/database.dump" > "$backup/database.list"
test -s "$backup/database.list"
sha256sum "$backup/database.dump" > "$backup/database.sha256"
python3 "$stage/tools/release/operations-help-public-check.py" capture "$backup/public-configuration.before.json"
tar -czf "$backup/protected-before.tar.gz" -C "$backup" database.dump database.list database.sha256 profile.before.json protected-files.before.sha256 public-configuration.before.json
chmod 600 "$backup/protected-before.tar.gz"
sha256sum "$backup/protected-before.tar.gz"
printf '%s\n' 'Backup prepared only. Download and verify it before any source/content apply.'
