#!/bin/sh
set -eu

db_file="${THEATER_DB:-/app/var/theater.sqlite}"
mkdir -p "$(dirname "$db_file")"

if [ ! -f "$db_file" ]; then
	php /app/database/seed.php
fi

exec "$@"
