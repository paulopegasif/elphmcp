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
	openspec
	CONTRIBUTING.md
	SECURITY.md
	bin/build-zip.sh
	bin/mcp-proxy.test.mjs
	bin/visual/shot.test.mjs
)

STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

# BUILD_REF lets tests/integration/run.sh build uncommitted work (a
# `git stash create` commit); releases always build HEAD.
git -C "$ROOT" archive "${BUILD_REF:-HEAD}" --prefix="$SLUG/" | tar -x -C "$STAGE"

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

# Unguarded `require_once ELPHMCP_DIR . '<path>'` pointing at a file that is not
# in the build. PHP makes this fatal at the require line, so a single stale line
# left behind by a deleted feature takes down every request that reaches it —
# which is how a dead Freemius upsell banner white-screened all of wp-admin while
# the front end kept serving 200s. Guarded lookups (file_exists, Pro_Loader::path)
# are fine and are not matched here: only require/include statements are.
DANGLING=0
while IFS= read -r ref; do
	file="${ref%%:*}"
	target="${ref#*:}"
	if [ ! -e "$STAGE/$SLUG/$target" ]; then
		echo "error: $file requires '$target', which is not in the build" >&2
		DANGLING=$((DANGLING + 1))
	fi
done < <(
	grep -rhnoE "(require|include)(_once)? +ELPHMCP_DIR \. '[^']+'" "$STAGE/$SLUG" --include='*.php' 2>/dev/null |
		sed -E "s/^.*ELPHMCP_DIR \. '([^']+)'.*$/\1/" |
		sort -u |
		while read -r t; do
			src=$(grep -rlE "(require|include)(_once)? +ELPHMCP_DIR \. '$(printf '%s' "$t" | sed 's/[].[^$*\/]/\\&/g')'" "$STAGE/$SLUG" --include='*.php' | head -1)
			printf '%s:%s\n' "${src#"$STAGE/$SLUG/"}" "$t"
		done
)
if [ "$DANGLING" -gt 0 ]; then
	echo "error: $DANGLING dangling require(s) — refusing to ship" >&2
	exit 1
fi

# Jetpack autoloader manifests pointing at files that are not in the build.
#
# This one bites from a distance and does not look like our bug. The Jetpack
# autoloader ARBITRATES ACROSS PLUGINS: whichever active plugin ships the
# highest autoloader version drives the request and loads every participating
# plugin's manifests, ours included. So a manifest entry we ship pointing at a
# file we do NOT ship becomes a fatal require inside a stranger's plugin, with a
# stack trace that never mentions ELPHMCP.
#
# That is exactly what shipped: the manifests were committed from a `composer
# install` WITH dev dependencies, so the filemap listed phpunit and
# myclabs/deep-copy — both pruned from the archive by .gitignore. Regenerate the
# manifests from a `composer install --no-dev` before committing them.
MANIFEST_ERRORS="$(
	php -r '
		$stage = $argv[1];
		$dir   = $stage . "/vendor/composer";
		$bad   = 0;
		foreach ( array( "jetpack_autoload_filemap.php", "jetpack_autoload_classmap.php", "jetpack_autoload_psr4.php" ) as $manifest ) {
			$file = $dir . "/" . $manifest;
			if ( ! is_file( $file ) ) {
				continue; // A manifest with no entries is simply not generated.
			}
			$entries = require $file;
			foreach ( (array) $entries as $key => $entry ) {
				foreach ( (array) ( $entry["path"] ?? array() ) as $path ) {
					if ( ! file_exists( $path ) ) {
						fwrite( STDERR, sprintf( "error: %s maps %s to %s, which is not in the build\n", $manifest, $key, $path ) );
						$bad++;
					}
				}
			}
		}
		exit( $bad > 0 ? 1 : 0 );
	' "$STAGE/$SLUG" 2>&1 >/dev/null
)" || {
	printf '%s\n' "$MANIFEST_ERRORS" >&2
	echo "error: jetpack autoloader manifest references missing files — refusing to ship" >&2
	exit 1
}

mkdir -p "$OUT_DIR"
# Absolute: the zip is written from inside the staging dir, so a relative
# OUT_DIR (e.g. `bin/build-zip.sh dist` in CI) would resolve against it.
OUT_DIR="$(cd "$OUT_DIR" && pwd)"
ZIP="$OUT_DIR/$SLUG-$VERSION.zip"
rm -f "$ZIP"
( cd "$STAGE" && zip -qr "$ZIP" "$SLUG" )

echo "$ZIP"
echo "  version: $VERSION"
echo "  size:    $(du -h "$ZIP" | cut -f1)"
echo "  files:   $(unzip -l "$ZIP" | tail -1 | awk '{print $2}')"
