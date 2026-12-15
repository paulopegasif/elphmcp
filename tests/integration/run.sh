#!/usr/bin/env bash
#
# Installs the release zip on a fresh, real WordPress and runs smoke.mjs
# against it: REST index, front page, every ELPHMCP admin screen, and an MCP
# session (initialize, tools/list, real tool calls) with an application password.
# Then fails on any PHP notice, warning, deprecation or fatal from the plugin.
#
# The unit suite runs on a stubbed WordPress, so it cannot catch what broke
# production before: a fatal in wp-admin, or the whole /wp-json/ answering 500
# next to Elementor's own copy of the MCP Adapter. This can.
#
# Needs: php (with mysqli), node 18+, curl, unzip, and a reachable MySQL/MariaDB
# whose user may create the database. WP-CLI is downloaded if not on PATH.
#
# Env:
#   DB_HOST (127.0.0.1:3306)  DB_USER (root)  DB_PASS (root)  DB_NAME (elphmcp_it)
#   WP_VERSION (latest)  WITH_ELEMENTOR (0|1)  PORT (8899)  KEEP (0|1: keep the site)
#
# Usage: tests/integration/run.sh            (tests/integration/local.sh starts a DB in Docker)
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DB_HOST="${DB_HOST:-127.0.0.1:3306}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-root}"
DB_NAME="${DB_NAME:-elphmcp_it}"
WP_VERSION="${WP_VERSION:-latest}"
WITH_ELEMENTOR="${WITH_ELEMENTOR:-0}"
PORT="${PORT:-8899}"
KEEP="${KEEP:-0}"
SITE_URL="http://127.0.0.1:$PORT"
ADMIN_USER=admin
ADMIN_PASS="smoke-$RANDOM-$RANDOM"

WORK="$(mktemp -d)"
WP_DIR="$WORK/wp"
SERVER_PID=""
stop_server() {
	# With PHP_CLI_SERVER_WORKERS the workers outlive their parent and keep the
	# port, serving a docroot that is about to be deleted: stop them too.
	if [ -n "$SERVER_PID" ]; then
		pkill -P "$SERVER_PID" 2>/dev/null || true
		kill "$SERVER_PID" 2>/dev/null || true
		wait "$SERVER_PID" 2>/dev/null || true
		SERVER_PID=""
	fi
}
cleanup() {
	stop_server
	if [ "$KEEP" = "1" ]; then
		echo "kept: $WP_DIR (server log $WORK/server.log)"
	else
		rm -rf "$WORK"
	fi
}
trap cleanup EXIT

log() { printf '\n==> %s\n' "$*"; }

# --- WP-CLI ----------------------------------------------------------------
if command -v wp >/dev/null 2>&1; then
	WP_BIN=(command wp) # `command`: the wp() function below would call itself
else
	CACHE="${XDG_CACHE_HOME:-$HOME/.cache}/elphmcp-it"
	mkdir -p "$CACHE"
	if [ ! -f "$CACHE/wp-cli.phar" ]; then
		log "downloading WP-CLI"
		curl -fsSL -o "$CACHE/wp-cli.phar" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
	fi
	WP_BIN=(php -d memory_limit=512M "$CACHE/wp-cli.phar")
fi
wp() { "${WP_BIN[@]}" --path="$WP_DIR" --quiet "$@"; }

# --- Build the exact artifact we ship ---------------------------------------
log "building release zip"
# Uncommitted changes to tracked files are included through a stash commit,
# so a fix can be checked before it is committed. New untracked files are not.
BUILD_REF="$(git -C "$ROOT" stash create)"
if [ -n "$BUILD_REF" ]; then
	echo "building the working tree (uncommitted changes included)"
else
	BUILD_REF=HEAD
fi
if [ -n "$(git -C "$ROOT" ls-files --others --exclude-standard -- includes elphmcp.php)" ]; then
	echo "warning: untracked files under includes/ are not in the zip; git add them first" >&2
fi
BUILD_REF="$BUILD_REF" "$ROOT/bin/build-zip.sh" "$WORK/dist" >/dev/null
ZIP="$(ls "$WORK"/dist/elphmcp-*.zip)"
EXPECT_VERSION="$(basename "$ZIP" .zip)"
EXPECT_VERSION="${EXPECT_VERSION#elphmcp-}"
echo "zip: $(basename "$ZIP")"

# --- WordPress --------------------------------------------------------------
log "installing WordPress $WP_VERSION"
mkdir -p "$WP_DIR"
wp core download --version="$WP_VERSION" --skip-content
mkdir -p "$WP_DIR/wp-content/plugins" "$WP_DIR/wp-content/themes"
wp config create --dbhost="$DB_HOST" --dbuser="$DB_USER" --dbpass="$DB_PASS" --dbname="$DB_NAME" --skip-check \
	--extra-php <<'PHP'
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' ); // application passwords over plain HTTP
define( 'DISABLE_WP_CRON', true );
PHP
wp db drop --yes 2>/dev/null || true
wp db create
wp core install --url="$SITE_URL" --title="ELPHMCP Smoke" --admin_user="$ADMIN_USER" \
	--admin_password="$ADMIN_PASS" --admin_email=smoke@example.invalid --skip-email
wp theme install twentytwentyfive --activate
echo "WordPress $(wp core version)"

if [ "$WITH_ELEMENTOR" = "1" ]; then
	log "installing Elementor (it bundles its own MCP Adapter)"
	wp plugin install elementor --activate
	echo "Elementor $(wp plugin get elementor --field=version)"
fi

log "activating ELPHMCP from the zip"
wp plugin install "$ZIP" --activate
wp plugin is-active elphmcp

# The last 24-character token: PHP may print core deprecations on stdout too.
APP_PASS="$(wp user application-password create "$ADMIN_USER" smoke --porcelain | grep -E '^[A-Za-z0-9]{24}$' | tail -n1)"
[ -n "$APP_PASS" ] || { echo "error: could not create an application password" >&2; exit 1; }
# One request through WP-CLI seeds the disabled-by-default tools, as the first
# web request after an install does.
# Written to a file: PHP may print deprecations from WordPress core to stdout.
ELPHMCP_IT_OUT="$WORK/disabled.json" wp eval 'do_action( "admin_init" ); file_put_contents( getenv( "ELPHMCP_IT_OUT" ), wp_json_encode( array_values( (array) get_option( "elphmcp_disabled_tools", array() ) ) ) );' 
DISABLED_TOOLS="$(cat "$WORK/disabled.json")"

# --- Serve it ---------------------------------------------------------------
log "starting PHP server on $SITE_URL"
if curl -s -o /dev/null --max-time 2 "$SITE_URL/"; then
	echo "error: something already listens on port $PORT (a leftover server?); set PORT" >&2
	exit 1
fi
PHP_CLI_SERVER_WORKERS=4 php -S "127.0.0.1:$PORT" -t "$WP_DIR" >"$WORK/server.log" 2>&1 &
SERVER_PID=$!
for _ in $(seq 1 50); do
	curl -fsS -o /dev/null "$SITE_URL/wp-login.php" 2>/dev/null && break
	sleep 0.2
done

# --- Smoke ------------------------------------------------------------------
log "smoke checks (WITH_ELEMENTOR=$WITH_ELEMENTOR)"
STATUS=0
SITE_URL="$SITE_URL" ADMIN_USER="$ADMIN_USER" ADMIN_PASS="$ADMIN_PASS" APP_PASS="$APP_PASS" \
	EXPECT_VERSION="$EXPECT_VERSION" DISABLED_TOOLS="$DISABLED_TOOLS" WITH_ELEMENTOR="$WITH_ELEMENTOR" \
	node "$ROOT/tests/integration/smoke.mjs" || STATUS=1
stop_server

# --- PHP errors from the plugin ----------------------------------------------
log "PHP errors logged from plugins/elphmcp"
DEBUG_LOG="$WP_DIR/wp-content/debug.log"
if [ -f "$DEBUG_LOG" ] && grep -E 'PHP (Fatal|Parse|Warning|Notice|Deprecated)' "$DEBUG_LOG" | grep -q 'plugins/elphmcp/'; then
	grep -E 'PHP (Fatal|Parse|Warning|Notice|Deprecated)' "$DEBUG_LOG" | grep 'plugins/elphmcp/' | sort | uniq -c | sort -rn | head -40
	STATUS=1
else
	echo "none"
fi

exit "$STATUS"
