#!/bin/sh
set -eu

db_file="${THEATER_DB:-/app/src/var/theater.sqlite}"
mkdir -p "$(dirname "$db_file")"

if [ ! -f "$db_file" ]; then
	php /app/src/seed.php
fi

exec "$@"
