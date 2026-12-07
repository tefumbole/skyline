#!/bin/bash
# Skyline Hotel and BeyondTechWorld (PHP) keep the CPU.
# A Node app that dies in a loop is stopped instead of restarting forever.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DUMP=/root/.pm2/dump.pm2
BACKUP=/root/pm2-dump-before-priority

if [[ ! -f "$DUMP" ]]; then
  echo "PM2 dump not found at $DUMP" >&2
  exit 1
fi

install -d /etc/systemd/system/php7.4-fpm.service.d
install -d /etc/systemd/system/nginx.service.d
install -d /etc/systemd/system/mariadb.service.d
install -d /etc/systemd/system/pm2-root.service.d
install -m 644 "$ROOT/tools/systemd/php-nginx-mariadb-priority.conf" /etc/systemd/system/php7.4-fpm.service.d/priority.conf
install -m 644 "$ROOT/tools/systemd/php-nginx-mariadb-priority.conf" /etc/systemd/system/nginx.service.d/priority.conf
install -m 644 "$ROOT/tools/systemd/php-nginx-mariadb-priority.conf" /etc/systemd/system/mariadb.service.d/priority.conf
install -m 644 "$ROOT/tools/systemd/pm2-root-limit.conf" /etc/systemd/system/pm2-root.service.d/limit.conf

cp -a "$DUMP" "$BACKUP"
python3 - "$DUMP" << 'PY'
import json, sys
path = sys.argv[1]
frozen = {
    "alphabridge-api",
    "beyondtechworld-api",
    "manukeza-api",
    "newvision-api",
}
apps = json.load(open(path))
seen = set()
for app in apps:
    name = app.get("name")
    seen.add(name)
    app["min_uptime"] = 20000
    app["max_restarts"] = 5
    app["exp_backoff_restart_delay"] = 2000
    app["unstable_restarts"] = 0
    app["created_at"] = None
    if name in frozen:
        app["status"] = "stopped"
        app["autorestart"] = False
        app["autostart"] = False
json.dump(apps, open(path, "w"))
missing = frozen - seen
if missing:
    sys.stderr.write("missing apps: %s\n" % ", ".join(sorted(missing)))
print("dump updated", len(apps))
PY

systemctl daemon-reload
systemctl restart php7.4-fpm nginx
systemctl set-property mariadb.service CPUWeight=10000
systemctl restart pm2-root
echo "priority sites protected"
