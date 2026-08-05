#!/usr/bin/env bash
#
# Builds the installable plugin zip.
#
# The source of truth for what ships is `git archive HEAD` — so anything
# untracked or gitignored (dev vendor packages, bin/visual/node_modules) is
# excluded for free, and the curated vendor/ subset in .gitignore is what
# lands in the zip. On top of that we drop the files that are tracked but are
# development-only.
#
# Usage: bin/build-zip.sh [output-dir]   (default: dist/)
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT_DIR="${1:-$ROOT/dist}"
SLUG="elphmcp"

# Version comes from the plugin header, never from a second place that can drift.
VERSION="$(sed -n 's/^ \* Version: *//p' "$ROOT/$SLUG.php" | head -1 | tr -d '[:space:]')"
if [ -z "$VERSION" ]; then
	echo "error: could not read Version from $SLUG.php" >&2
	exit 1
fi

# Tracked-but-development-only paths. Everything else tracked is shipped.
EXCLUDE=(
	tests
	.github
	.claude
	phpunit.xml
	composer.json
	composer.lock
	CLAUDE.md
	TODO.md
	CONTRIBUTING.md
	SECURITY.md
	bin/build-zip.sh
	bin/smoke-free-build.sh
	bin/mcp-proxy.test.mjs
	bin/visual/shot.test.mjs
)

STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

git -C "$ROOT" archive HEAD --prefix="$SLUG/" | tar -x -C "$STAGE"

for path in "${EXCLUDE[@]}"; do
	rm -rf "${STAGE:?}/$SLUG/$path"
done

# Fail loudly rather than shipping a plugin that cannot boot: the MCP adapter is
# a committed Composer dependency and the Jetpack autoloader is how it loads.
for required in "$SLUG/$SLUG.php" "$SLUG/vendor/autoload_packages.php" "$SLUG/vendor/composer/jetpack_autoload_classmap.php"; do
	if [ ! -f "$STAGE/$required" ]; then
		echo "error: $required missing from the build — refusing to ship" >&2
		exit 1
	fi
done

mkdir -p "$OUT_DIR"
ZIP="$OUT_DIR/$SLUG-$VERSION.zip"
rm -f "$ZIP"
( cd "$STAGE" && zip -qr "$ZIP" "$SLUG" )

echo "$ZIP"
echo "  version: $VERSION"
echo "  size:    $(du -h "$ZIP" | cut -f1)"
echo "  files:   $(unzip -l "$ZIP" | tail -1 | awk '{print $2}')"
