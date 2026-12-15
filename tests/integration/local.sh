#!/usr/bin/env bash
#
# Runs tests/integration/run.sh on this machine with a throwaway MariaDB in
# Docker. Extra env (WITH_ELEMENTOR=1, WP_VERSION=6.9, KEEP=1) passes through.
#
# Usage: tests/integration/local.sh
#
set -euo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
NAME="elphmcp-it-db-$$"
DB_PORT="${DB_PORT:-33061}"

docker run -d --rm --name "$NAME" -e MARIADB_ROOT_PASSWORD=root -p "127.0.0.1:$DB_PORT:3306" mariadb:11 >/dev/null
trap 'docker stop "$NAME" >/dev/null 2>&1 || true' EXIT

printf 'waiting for MariaDB'
for _ in $(seq 1 60); do
	if docker exec "$NAME" mariadb-admin ping -uroot -proot --silent >/dev/null 2>&1; then
		break
	fi
	printf '.'
	sleep 1
done
echo

DB_HOST="127.0.0.1:$DB_PORT" DB_USER=root DB_PASS=root "$HERE/run.sh"
