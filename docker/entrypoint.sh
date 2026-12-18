#!/bin/sh
set -e

# Listen on the port provided by the platform (default 80)
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Wait for the database, then create tables / starter data / admin (idempotent)
i=0
until php scripts/init_db.php; do
  i=$((i+1))
  if [ "$i" -ge 20 ]; then
    echo "Database is not reachable - starting the web server anyway." >&2
    break
  fi
  echo "Waiting for database ($i/20)..." >&2
  sleep 3
done

exec apache2-foreground
