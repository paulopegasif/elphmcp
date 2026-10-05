<?php
/**
 * Agent Skills catalog.
 *
 * Discovers, parses, and provides access to agent skills bundled with ELPHMCP
 * or installed in the skills/ or .agents/skills/ directories.
 *
 * @package ELPHMCP
 * @since   3.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Skill_Catalog {

	/**
	 * Cached catalog items.
	 *
	 * @var array<string, array>|null
	 */
	private static $catalog = null;

	/**
	 * Hook runtime seams (discovery context).
	 */
	public static function init(): void {
		add_filter( 'elphmcp_discovery_skills', array( __CLASS__, 'discovery_catalog' ) );
	}

	/**
	 * Returns candidate directories to scan for skills.
	 *
	 * @return string[]
	 */
	public static function get_skill_directories(): array {
		$dirs = array();

		if ( defined( 'ELPHMCP_DIR' ) ) {
			$candidate_dirs = array(
				ELPHMCP_DIR . 'skills',
				ELPHMCP_DIR . '.agents/skills',
			);

			foreach ( $candidate_dirs as $candidate ) {
				if ( is_dir( $candidate ) && is_readable( $candidate ) ) {
					$dirs[] = $candidate;
				}
			}
		}

		return (array) apply_filters( 'elphmcp_skill_directories', $dirs );
	}

	/**
	 * Resets in-memory cached skills catalog.
	 */
	public static function reset_cache(): void {
		self::$catalog = null;
	}

	/**
	 * Returns all discovered skills keyed by slug.
	 *
	 * @return array<string, array>
	 */
	public static function all(): array {
		if ( null !== self::$catalog ) {
			return self::$catalog;
		}

		$catalog = array();
		$dirs    = self::get_skill_directories();

		foreach ( $dirs as $base_dir ) {
			self::scan_directory( $base_dir, '', $catalog );
		}

		self::$catalog = $catalog;
		return self::$catalog;
	}

	/**
	 * Recursively scans directory up to 1 nested level.
	 *
	 * @param string               $dir      Directory path to scan.
	 * @param string               $prefix   Prefix for sub-skills (e.g. 'domain/').
	 * @param array<string, array> &$catalog Reference to catalog array.
	 * @param int                  $depth    Current recursion depth.
	 */
	private static function scan_directory( string $dir, string $prefix, array &$catalog, int $depth = 0 ): void {
		if ( ! is_dir( $dir ) || ! is_readable( $dir ) || $depth > 2 ) {
			return;
		}

		$entries = scandir( $dir );
		if ( false === $entries ) {
			return;
		}

		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry || 0 === strpos( $entry, '.' ) ) {
				continue;
			}

			// Skip internal/meta directories.
			if ( in_array( $entry, array( 'skills', 'node_modules', 'vendor', 'tests' ), true ) ) {
				continue;
			}

			$path = $dir . DIRECTORY_SEPARATOR . $entry;
			if ( ! is_dir( $path ) ) {
				continue;
			}

			$slug = ( '' !== $prefix ? $prefix . '/' : '' ) . $entry;

			// Skip OpenSpec internal workflow skills by default from MCP runtime.
			if ( 0 === strpos( $entry, 'openspec-' ) ) {
				if ( ! apply_filters( 'elphmcp_include_openspec_skills', false ) ) {
					continue;
				}
			}

			$skill_file = $path . DIRECTORY_SEPARATOR . 'SKILL.md';
			if ( file_exists( $skill_file ) && is_readable( $skill_file ) ) {
				if ( ! isset( $catalog[ $slug ] ) ) {
					$meta = self::read_skill_meta( $slug, $path, $skill_file );
					if ( ! empty( $meta ) ) {
						$catalog[ $slug ] = $meta;
					}
				}
			}

			// Scan one level deeper for domain sub-skills.
			if ( $depth < 1 ) {
				self::scan_directory( $path, $slug, $catalog, $depth + 1 );
			}
		}
	}

	/**
	 * Reads and parses metadata from a skill directory and SKILL.md.
	 *
	 * @param string $slug       Skill slug.
	 * @param string $skill_dir  Skill directory absolute path.
	 * @param string $skill_file SKILL.md absolute path.
	 * @return array
	 */
	private static function read_skill_meta( string $slug, string $skill_dir, string $skill_file ): array {
		$content = file_get_contents( $skill_file );
		if ( false === $content ) {
			return array();
		}

		$parsed = self::parse_frontmatter( $content );
		$files  = self::gather_skill_files( $skill_dir );

		$name = ! empty( $parsed['name'] ) ? $parsed['name'] : self::humanize_slug( $slug );
		$desc = ! empty( $parsed['description'] ) ? $parsed['description'] : '';

		return array(
			'slug'        => $slug,
			'name'        => $name,
			'description' => $desc,
			'file'        => 'SKILL.md',
			'path'        => $skill_file,
			'dir'         => $skill_dir,
			'files_count' => count( $files ),
			'files'       => $files,
		);
	}

	/**
	 * Gathers relative file paths of documentation and recipes inside the skill directory.
	 *
	 * @param string $skill_dir Skill directory absolute path.
	 * @return string[]
	 */
	private static function gather_skill_files( string $skill_dir ): array {
		$files    = array();
		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $skill_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::SELF_FIRST
		);

		foreach ( $iterator as $info ) {
			if ( $info->isDir() ) {
				continue;
			}
			$filename = $info->getFilename();
			if ( 0 === strpos( $filename, '.' ) ) {
				continue;
			}
			$rel_path = ltrim( substr( $info->getPathname(), strlen( $skill_dir ) ), DIRECTORY_SEPARATOR . '/' );
			$rel_path = str_replace( DIRECTORY_SEPARATOR, '/', $rel_path );
			$files[]  = $rel_path;
		}

		sort( $files );
		return $files;
	}

	/**
	 * Parses frontmatter YAML (or falls back to heading/paragraph).
	 *
	 * @param string $content Raw markdown content.
	 * @return array{name: string, description: string}
	 */
	public static function parse_frontmatter( string $content ): array {
		$name        = '';
		$description = '';

		if ( preg_match( '/^---\s*\r?\n(.*?)\r?\n---\s*(?:\r?\n|$)/s', $content, $matches ) ) {
			$yaml = $matches[1];

			// Name:
			if ( preg_match( '/^name:\s*([^\r\n]+)/m', $yaml, $name_matches ) ) {
				$name = trim( trim( $name_matches[1] ), '"\'' );
			}

			// Description:
			if ( preg_match( '/^description:\s*([>|]?)\s*(.*?)(?=\n[a-zA-Z0-9_\-]+:|$)/s', $yaml, $desc_matches ) ) {
				$desc_body = trim( $desc_matches[2] );
				// Clean up folded multiline YAML:
				$desc_lines = array_map( 'trim', explode( "\n", $desc_body ) );
				$description = trim( implode( ' ', array_filter( $desc_lines ) ) );
				$description = trim( $description, '"\'' );
			}
		}

		// Fallback to top-level heading.
		if ( empty( $name ) ) {
			if ( preg_match( '/^#\s+(.+)$/m', $content, $h1_matches ) ) {
				$name = trim( $h1_matches[1] );
			}
		}

		// Fallback to first non-empty paragraph.
		if ( empty( $description ) ) {
			$stripped = preg_replace( '/^---\s*\r?\n(.*?)\r?\n---\s*(?:\r?\n|$)/s', '', $content );
			$paragraphs = preg_split( '/\r?\n\s*\r?\n/', trim( (string) $stripped ) );
			if ( ! empty( $paragraphs ) ) {
				foreach ( $paragraphs as $p ) {
					$p = trim( $p );
					if ( '' !== $p && 0 !== strpos( $p, '#' ) ) {
						$description = preg_replace( '/\s+/', ' ', $p );
						break;
					}
				}
			}
		}

		return array(
			'name'        => $name,
			'description' => $description,
		);
	}

	/**
	 * Converts a kebab-case slug into a friendly human title.
	 *
	 * @param string $slug Skill slug.
	 * @return string
	 */
	public static function humanize_slug( string $slug ): string {
		$parts = explode( '/', $slug );
		$leaf  = end( $parts );
		return ucwords( str_replace( array( '-', '_' ), ' ', $leaf ) );
	}

	/**
	 * Returns filtered list of skills.
	 *
	 * @param string $search Optional keyword.
	 * @return array
	 */
	public static function list( string $search = '' ): array {
		$all   = self::all();
		$items = array();

		$search = strtolower( trim( $search ) );

		foreach ( $all as $skill ) {
			if ( '' !== $search ) {
				$matches = false !== strpos( strtolower( $skill['slug'] ), $search )
					|| false !== strpos( strtolower( $skill['name'] ), $search )
					|| false !== strpos( strtolower( $skill['description'] ), $search );

				if ( ! $matches ) {
					continue;
				}
			}

			$items[] = array(
				'slug'        => $skill['slug'],
				'name'        => $skill['name'],
				'description' => $skill['description'],
				'files_count' => $skill['files_count'],
				'files'       => $skill['files'],
			);
		}

		return $items;
	}

	/**
	 * Gets a specific skill or reference file with path traversal security guards.
	 *
	 * @param string $slug Skill slug.
	 * @param string $file Optional relative file (defaults to SKILL.md).
	 * @return array|WP_Error
	 */
	public static function get( string $slug, string $file = '' ) {
		// Validate slug characters (alphanumeric, dash, underscore, optional single slash for sub-skill).
		if ( ! preg_match( '/^[a-zA-Z0-9_\-]+(\/[a-zA-Z0-9_\-]+)?$/', $slug ) ) {
			return new WP_Error( 'invalid_slug', __( 'Invalid skill slug.', 'elphmcp' ), array( 'status' => 400 ) );
		}

		$all = self::all();
		if ( ! isset( $all[ $slug ] ) ) {
			return new WP_Error( 'skill_not_found', sprintf( __( "Skill '%s' not found.", 'elphmcp' ), $slug ), array( 'status' => 404 ) );
		}

		$skill = $all[ $slug ];
		$target_file = empty( $file ) ? 'SKILL.md' : trim( $file, '/\\' );

		// Security: prevent directory traversal.
		if ( str_contains( $target_file, '..' ) || 0 === strpos( $target_file, '/' ) || 0 === strpos( $target_file, '\\' ) ) {
			return new WP_Error( 'invalid_file_path', __( 'Directory traversal is not allowed.', 'elphmcp' ), array( 'status' => 400 ) );
		}

		$abs_file = $skill['dir'] . DIRECTORY_SEPARATOR . str_replace( '/', DIRECTORY_SEPARATOR, $target_file );
		$real_dir = realpath( $skill['dir'] );
		$real_file = realpath( $abs_file );

		if ( false === $real_file || false === $real_dir || 0 !== strpos( $real_file, $real_dir ) || ! is_readable( $real_file ) ) {
			return new WP_Error(
				'skill_file_not_found',
				sprintf( __( "File '%s' not found in skill '%s'.", 'elphmcp' ), $target_file, $slug ),
				array( 'status' => 404 )
			);
		}

		$content = file_get_contents( $real_file );
		if ( false === $content ) {
			return new WP_Error( 'read_error', __( 'Could not read skill file.', 'elphmcp' ), array( 'status' => 500 ) );
		}

		return array(
			'slug'            => $skill['slug'],
			'name'            => $skill['name'],
			'description'     => $skill['description'],
			'file'            => str_replace( DIRECTORY_SEPARATOR, '/', $target_file ),
			'content'         => $content,
			'available_files' => $skill['files'],
		);
	}

	/**
	 * Composes the ## Agent Skills discovery catalog for site context.
	 *
	 * @return string
	 */
	public static function discovery_catalog(): string {
		if ( class_exists( 'ELPHMCP_Agent_Skills_Module' ) && ! ELPHMCP_Agent_Skills_Module::is_enabled() ) {
			return '';
		}

		$skills = self::all();
		if ( empty( $skills ) ) {
			return '';
		}

		$lines   = array();
		$lines[] = '## Agent Skills';
		$lines[] = 'Specialized recipes and guides available on this site. Use the `elphmcp/get-skill` tool with `slug` to load:';

		foreach ( $skills as $skill ) {
			$desc = $skill['description'];
			if ( strlen( $desc ) > 140 ) {
				$desc = substr( $desc, 0, 137 ) . '...';
			}
			$lines[] = sprintf( '- **`%s`**: %s', $skill['slug'], $desc );
		}

		return implode( "\n", $lines );
	}
}
