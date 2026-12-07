#!/bin/bash
# Removes the persistence used on this host: a cron that plants a setuid
# shell, and hidden setuid files in temporary directories.
# The www-data crontab is the real scheduler. This script does not remove it.
LOG=/var/log/host-guard.log
note() { echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) $1" >> "$LOG"; }

shopt -s nullglob
for f in /etc/cron.d/*; do
  base=$(basename "$f")
  case "$base" in
    certbot|docker-builder-prune|docker-image-prune|e2scrub_all|monarx-update|php|sysstat|host-guard) continue ;;
  esac
  if grep -Eiq '4755|chmod[[:space:]]+\+s|artxroot|artxcmd' "$f"; then
    rm -f "$f"
    note "removed cron $base"
  fi
done

find /tmp /var/tmp /dev/shm /usr/local/bin -xdev -perm -4000 -type f -name '.*' -print 2>/dev/null \
  | while read -r planted; do
      rm -f "$planted"
      note "removed setuid $planted"
    done

rm -f /usr/local/bin/.artxroot /usr/local/bin/.artxb /var/tmp/.artxb /var/tmp/.artxcmd.sh /tmp/crack.py /tmp/crack.out \
  /var/www/skylinehotel/bp1205.txt \
  /var/www/skylinehotel/artx152890.txt \
  /var/www/skylinehotel/artx_154378.txt \
  /var/www/skylinehotel/public/bp1205.txt \
  /var/www/skylinehotel/public/artx_154378.txt \
  /var/www/skylinehotel/laravel-app/bp1205.txt \
  /var/www/skylinehotel/laravel-app/artx_dirs.txt \
  /var/www/skylinehotel/laravel-app/artx_envs.txt \
  /var/www/skylinehotel/laravel-app/public/bp1205.txt \
  /var/www/skylinehotel/laravel-app/public/artx_154378.txt \
  /var/www/skylinehotel/laravel-app/public/s162534_probe.txt \
  /var/www/skylinehotel/laravel-app/storage/app/artx_env_bak_2015

if crontab -u www-data -l 2>/dev/null | grep -Eiq 'artxroot|artxcmd|4755|chmod[[:space:]]+\+s'; then
  note "www-data crontab contains a planted job; left in place for review"
fi

if pgrep -f 'python3 .*crack\.py' >/dev/null 2>&1; then
  pkill -f 'python3 .*crack\.py' || true
  note "stopped cracker"
fi
