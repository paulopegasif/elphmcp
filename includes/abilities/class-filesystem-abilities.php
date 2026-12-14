<?php
/**
 * Filesystem MCP tools: read/list/search (enabled) + write/edit/delete
 * (disabled-by-default). Every path is confined to ABSPATH by
 * ELPHMCP_Filesystem_Guard. Writes require edit_files + respect
 * DISALLOW_FILE_EDIT; delete requires confirm:true.
 *
 * @package ELPHMCP
 * @since   3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.0.0
 */
class ELPHMCP_Filesystem_Abilities {

	/** @var string[] */
	private $ability_names = array();

	public function get_ability_names(): array {
		return $this->ability_names;
	}

	public function register(): void {
		$this->register_read_file();
		$this->register_list_directory();
		$this->register_search_files();
		$this->register_write_file();
		$this->register_edit_file();
		$this->register_delete_file();
	}

	/** All filesystem tools require manage_options (reads can expose secrets). */
	public function check_permission(): bool {
		return current_user_can( 'manage_options' );
	}

	// ---- read-file -----------------------------------------------------

	private function register_read_file(): void {
		$this->ability_names[] = 'elphmcp/read-file';
		elphmcp_register_ability(
			'elphmcp/read-file',
			array(
				'label'               => __( 'Read File', 'elphmcp' ),
				'description'         => __( 'Read a file inside the WordPress installation (core, plugins, themes, uploads). Optional line offset/limit for large files. Path is confined to the WP install.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_read_file' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'path'   => array( 'type' => 'string', 'description' => __( 'Path relative to the WordPress root (e.g. wp-content/themes/x/style.css).', 'elphmcp' ) ),
						'offset' => array( 'type' => 'integer', 'description' => __( '1-based start line.', 'elphmcp' ) ),
						'limit'  => array( 'type' => 'integer', 'description' => __( 'Number of lines to return from offset.', 'elphmcp' ) ),
					),
					'required'   => array( 'path' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_read_file( $input ) {
		$abs = ELPHMCP_Filesystem_Guard::resolve_path( (string) ( $input['path'] ?? '' ) );
		if ( is_wp_error( $abs ) ) {
			return $abs;
		}
		if ( ! is_file( $abs ) ) {
			return new \WP_Error( 'not_found', __( 'File not found.', 'elphmcp' ) );
		}
		if ( ELPHMCP_Filesystem_Guard::is_read_protected( $abs ) ) {
			return new \WP_Error( 'protected_read', __( 'This file holds site secrets and cannot be read through MCP.', 'elphmcp' ) );
		}
		$size = (int) filesize( $abs );
		if ( $size > ELPHMCP_Filesystem_Guard::MAX_READ_BYTES ) {
			return new \WP_Error( 'too_large', __( 'File exceeds the maximum readable size.', 'elphmcp' ) );
		}
		$content = (string) file_get_contents( $abs );
		$rel     = ELPHMCP_Filesystem_Guard::to_relative( $abs );
		if ( ! ELPHMCP_Filesystem_Guard::is_utf8( $content ) ) {
			return array( 'path' => $rel, 'size' => $size, 'binary' => true, 'message' => __( 'Binary file, not returned as text.', 'elphmcp' ) );
		}
		$offset = isset( $input['offset'] ) ? max( 1, (int) $input['offset'] ) : 0;
		$limit  = isset( $input['limit'] ) ? max( 0, (int) $input['limit'] ) : 0;
		if ( $offset || $limit ) {
			$lines   = explode( "\n", $content );
			$slice   = array_slice( $lines, $offset ? $offset - 1 : 0, $limit ? $limit : null );
			$content = implode( "\n", $slice );
		}
		return array(
			'path'    => $rel,
			'size'    => $size,
			'lines'   => substr_count( $content, "\n" ) + 1,
			'content' => $content,
		);
	}

	// ---- list-directory ------------------------------------------------

	private function register_list_directory(): void {
		$this->ability_names[] = 'elphmcp/list-directory';
		elphmcp_register_ability(
			'elphmcp/list-directory',
			array(
				'label'               => __( 'List Directory', 'elphmcp' ),
				'description'         => __( 'List entries (files/dirs with size + mtime) of a directory inside the WordPress install. Optional recursive (bounded) listing.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_list_directory' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'path'      => array( 'type' => 'string', 'description' => __( 'Directory path relative to the WP root. Defaults to the root.', 'elphmcp' ) ),
						'recursive' => array( 'type' => 'boolean', 'description' => __( 'Recurse up to 5 levels.', 'elphmcp' ) ),
					),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_list_directory( $input ) {
		$abs = ELPHMCP_Filesystem_Guard::resolve_path( (string) ( $input['path'] ?? '.' ) );
		if ( is_wp_error( $abs ) ) {
			return $abs;
		}
		if ( ! is_dir( $abs ) ) {
			return new \WP_Error( 'not_a_dir', __( 'Not a directory.', 'elphmcp' ) );
		}
		$recursive = ! empty( $input['recursive'] );
		$entries   = array();
		if ( $recursive ) {
			$it = new \RecursiveIteratorIterator(
				new \RecursiveDirectoryIterator( $abs, \FilesystemIterator::SKIP_DOTS ),
				\RecursiveIteratorIterator::SELF_FIRST
			);
			$it->setMaxDepth( 5 );
			foreach ( $it as $f ) {
				$entries[] = $this->entry( $f->getPathname() );
				if ( count( $entries ) >= 2000 ) {
					break;
				}
			}
		} else {
			foreach ( scandir( $abs ) as $name ) {
				if ( '.' === $name || '..' === $name ) {
					continue;
				}
				$entries[] = $this->entry( $abs . DIRECTORY_SEPARATOR . $name );
			}
		}
		return array( 'path' => ELPHMCP_Filesystem_Guard::to_relative( $abs ), 'entries' => $entries );
	}

	private function entry( string $abs ): array {
		return array(
			'name'  => basename( $abs ),
			'path'  => ELPHMCP_Filesystem_Guard::to_relative( $abs ),
			'type'  => is_dir( $abs ) ? 'dir' : 'file',
			'size'  => is_file( $abs ) ? (int) filesize( $abs ) : 0,
			'mtime' => (int) filemtime( $abs ),
		);
	}

	// ---- search-files --------------------------------------------------

	private function register_search_files(): void {
		$this->ability_names[] = 'elphmcp/search-files';
		elphmcp_register_ability(
			'elphmcp/search-files',
			array(
				'label'               => __( 'Search Files', 'elphmcp' ),
				'description'         => __( 'Search file contents for a string across a directory tree inside the WordPress install. Returns file:line matches. Filter by extensions; results are bounded.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_search_files' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'query'       => array( 'type' => 'string', 'description' => __( 'Substring to search for (case-sensitive).', 'elphmcp' ) ),
						'path'        => array( 'type' => 'string', 'description' => __( 'Directory root, relative to the WP root. Defaults to the root.', 'elphmcp' ) ),
						'extensions'  => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => __( 'Limit to these extensions, e.g. ["php","js"].', 'elphmcp' ) ),
						'max_results' => array( 'type' => 'integer', 'description' => __( 'Cap on matches (default 200, max 500).', 'elphmcp' ) ),
					),
					'required'   => array( 'query' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => true, 'destructive' => false ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_search_files( $input ) {
		$query = (string) ( $input['query'] ?? '' );
		if ( '' === $query ) {
			return new \WP_Error( 'missing_query', __( 'A search query is required.', 'elphmcp' ) );
		}
		$abs = ELPHMCP_Filesystem_Guard::resolve_path( (string) ( $input['path'] ?? '.' ) );
		if ( is_wp_error( $abs ) ) {
			return $abs;
		}
		if ( ! is_dir( $abs ) ) {
			return new \WP_Error( 'not_a_dir', __( 'Not a directory.', 'elphmcp' ) );
		}
		$exts = array();
		if ( ! empty( $input['extensions'] ) && is_array( $input['extensions'] ) ) {
			$exts = array_map( 'strtolower', array_map( 'strval', $input['extensions'] ) );
		}
		$cap     = min( 500, max( 1, isset( $input['max_results'] ) ? (int) $input['max_results'] : 200 ) );
		$matches = array();
		$it      = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $abs, \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::LEAVES_ONLY
		);
		foreach ( $it as $f ) {
			if ( ! $f->isFile() ) {
				continue;
			}
			if ( $exts && ! in_array( strtolower( $f->getExtension() ), $exts, true ) ) {
				continue;
			}
			if ( $f->getSize() > ELPHMCP_Filesystem_Guard::MAX_READ_BYTES ) {
				continue;
			}
			// A symlink is judged, confined and read by its target.
			$real = ELPHMCP_Filesystem_Guard::resolve_path( $f->getPathname() );
			if ( is_wp_error( $real ) || ELPHMCP_Filesystem_Guard::is_read_protected( $real ) ) {
				continue;
			}
			$content = (string) file_get_contents( $real );
			if ( ! ELPHMCP_Filesystem_Guard::is_utf8( $content ) ) {
				continue;
			}
			$rel = ELPHMCP_Filesystem_Guard::to_relative( $f->getPathname() );
			$ln  = 0;
			foreach ( explode( "\n", $content ) as $line ) {
				$ln++;
				if ( false !== strpos( $line, $query ) ) {
					$matches[] = array( 'file' => $rel, 'line' => $ln, 'text' => substr( trim( $line ), 0, 300 ) );
					if ( count( $matches ) >= $cap ) {
						return array( 'matches' => $matches, 'truncated' => true );
					}
				}
			}
		}
		return array( 'matches' => $matches, 'truncated' => false );
	}

	// ---- write-file ----------------------------------------------------

	private function register_write_file(): void {
		$this->ability_names[] = 'elphmcp/write-file';
		elphmcp_register_ability(
			'elphmcp/write-file',
			array(
				'label'               => __( 'Write File', 'elphmcp' ),
				'description'         => __( 'Create or overwrite a file inside the WordPress install. Backs up an existing file first. Refuses wp-config.php/.htaccess. Disabled by default; requires file-editing to be allowed.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_write_file' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'path'    => array( 'type' => 'string' ),
						'content' => array( 'type' => 'string' ),
					),
					'required'   => array( 'path', 'content' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => true ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_write_file( $input ) {
		$gate = ELPHMCP_Filesystem_Guard::writes_allowed();
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}
		$abs = ELPHMCP_Filesystem_Guard::resolve_path( (string) ( $input['path'] ?? '' ) );
		if ( is_wp_error( $abs ) ) {
			return $abs;
		}
		if ( ELPHMCP_Filesystem_Guard::is_protected( $abs ) ) {
			return new \WP_Error( 'protected', __( 'This file is protected from writes.', 'elphmcp' ) );
		}
		$content = (string) ( $input['content'] ?? '' );
		if ( strlen( $content ) > ELPHMCP_Filesystem_Guard::MAX_WRITE_BYTES ) {
			return new \WP_Error( 'too_large', __( 'Content exceeds the maximum writable size.', 'elphmcp' ) );
		}
		$existed = is_file( $abs );
		$backup  = ELPHMCP_Filesystem_Guard::backup( $abs );
		if ( is_wp_error( $backup ) ) {
			return $backup;
		}
		if ( ! wp_mkdir_p( dirname( $abs ) ) ) {
			return new \WP_Error( 'mkdir_failed', __( 'Could not create the parent directory.', 'elphmcp' ) );
		}
		$bytes = file_put_contents( $abs, $content );
		if ( false === $bytes ) {
			return new \WP_Error( 'write_failed', __( 'Could not write the file (check permissions).', 'elphmcp' ) );
		}
		self::invalidate_php_opcache( $abs );
		ELPHMCP_Filesystem_Guard::log( 'write', $abs );
		self::record_fs_change( 'write-file', $abs, $backup );
		return array(
			'path'   => ELPHMCP_Filesystem_Guard::to_relative( $abs ),
			'bytes'  => (int) $bytes,
			'action' => $existed ? 'overwritten' : 'created',
			'backup' => $backup ? ELPHMCP_Filesystem_Guard::to_relative( $backup ) : null,
		);
	}

	// ---- edit-file -----------------------------------------------------

	private function register_edit_file(): void {
		$this->ability_names[] = 'elphmcp/edit-file';
		elphmcp_register_ability(
			'elphmcp/edit-file',
			array(
				'label'               => __( 'Edit File', 'elphmcp' ),
				'description'         => __( 'Replace an exact string in a file (must match once unless replace_all). Backs up first. Refuses wp-config.php/.htaccess. Disabled by default.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_edit_file' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'path'        => array( 'type' => 'string' ),
						'old_string'  => array( 'type' => 'string' ),
						'new_string'  => array( 'type' => 'string' ),
						'replace_all' => array( 'type' => 'boolean' ),
					),
					'required'   => array( 'path', 'old_string', 'new_string' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => true ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_edit_file( $input ) {
		$gate = ELPHMCP_Filesystem_Guard::writes_allowed();
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}
		$abs = ELPHMCP_Filesystem_Guard::resolve_path( (string) ( $input['path'] ?? '' ) );
		if ( is_wp_error( $abs ) ) {
			return $abs;
		}
		if ( ELPHMCP_Filesystem_Guard::is_protected( $abs ) ) {
			return new \WP_Error( 'protected', __( 'This file is protected from writes.', 'elphmcp' ) );
		}
		if ( ! is_file( $abs ) ) {
			return new \WP_Error( 'not_found', __( 'File not found.', 'elphmcp' ) );
		}
		$content = (string) file_get_contents( $abs );
		if ( ! ELPHMCP_Filesystem_Guard::is_utf8( $content ) ) {
			return new \WP_Error( 'binary', __( 'Cannot edit a binary file.', 'elphmcp' ) );
		}
		$old = (string) ( $input['old_string'] ?? '' );
		$new = (string) ( $input['new_string'] ?? '' );
		if ( '' === $old ) {
			return new \WP_Error( 'empty_old', __( 'old_string must not be empty.', 'elphmcp' ) );
		}
		$count = substr_count( $content, $old );
		if ( 0 === $count ) {
			return new \WP_Error( 'no_match', __( 'old_string was not found in the file.', 'elphmcp' ) );
		}
		$all = ! empty( $input['replace_all'] );
		if ( $count > 1 && ! $all ) {
			return new \WP_Error( 'multiple_matches', __( 'old_string matched multiple times; pass replace_all or make it unique.', 'elphmcp' ) );
		}
		$backup = ELPHMCP_Filesystem_Guard::backup( $abs );
		if ( is_wp_error( $backup ) ) {
			return $backup;
		}
		if ( $all ) {
			$updated = str_replace( $old, $new, $content );
		} else {
			$pos     = strpos( $content, $old );
			$updated = substr( $content, 0, $pos ) . $new . substr( $content, $pos + strlen( $old ) );
		}
		if ( false === file_put_contents( $abs, $updated ) ) {
			return new \WP_Error( 'write_failed', __( 'Could not write the file (check permissions).', 'elphmcp' ) );
		}
		self::invalidate_php_opcache( $abs );
		ELPHMCP_Filesystem_Guard::log( 'edit', $abs );
		self::record_fs_change( 'edit-file', $abs, $backup );
		return array(
			'path'         => ELPHMCP_Filesystem_Guard::to_relative( $abs ),
			'replacements' => $all ? $count : 1,
			'backup'       => $backup ? ELPHMCP_Filesystem_Guard::to_relative( $backup ) : null,
		);
	}

	// ---- delete-file ---------------------------------------------------

	private function register_delete_file(): void {
		$this->ability_names[] = 'elphmcp/delete-file';
		elphmcp_register_ability(
			'elphmcp/delete-file',
			array(
				'label'               => __( 'Delete File', 'elphmcp' ),
				'description'         => __( 'Delete a file inside the WordPress install. Backs up first. Requires confirm:true. Refuses wp-config.php/.htaccess. Disabled by default.', 'elphmcp' ),
				'category'            => 'elphmcp',
				'execute_callback'    => array( $this, 'execute_delete_file' ),
				'permission_callback' => array( $this, 'check_permission' ),
				'input_schema'        => array(
					'type'       => 'object',
					'properties' => array(
						'path'    => array( 'type' => 'string' ),
						'confirm' => array( 'type' => 'boolean', 'description' => __( 'Must be true to delete.', 'elphmcp' ) ),
					),
					'required'   => array( 'path' ),
				),
				'output_schema'       => array( 'type' => 'object' ),
				'meta'                => array( 'annotations' => array( 'readonly' => false, 'destructive' => true ), 'show_in_rest' => true ),
			)
		);
	}

	/**
	 * @param array $input
	 * @return array|\WP_Error
	 */
	public function execute_delete_file( $input ) {
		if ( empty( $input['confirm'] ) || true !== $input['confirm'] ) {
			return new \WP_Error( 'confirm_required', __( 'Deleting a file requires confirm:true.', 'elphmcp' ) );
		}
		$gate = ELPHMCP_Filesystem_Guard::writes_allowed();
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}
		$abs = ELPHMCP_Filesystem_Guard::resolve_path( (string) ( $input['path'] ?? '' ) );
		if ( is_wp_error( $abs ) ) {
			return $abs;
		}
		if ( ELPHMCP_Filesystem_Guard::is_protected( $abs ) ) {
			return new \WP_Error( 'protected', __( 'This file is protected from deletion.', 'elphmcp' ) );
		}
		if ( ! is_file( $abs ) ) {
			return new \WP_Error( 'not_found', __( 'File not found.', 'elphmcp' ) );
		}
		$backup = ELPHMCP_Filesystem_Guard::backup( $abs );
		if ( is_wp_error( $backup ) ) {
			return $backup;
		}
		if ( ! unlink( $abs ) ) {
			return new \WP_Error( 'delete_failed', __( 'Could not delete the file (check permissions).', 'elphmcp' ) );
		}
		self::invalidate_php_opcache( $abs );
		ELPHMCP_Filesystem_Guard::log( 'delete', $abs );
		self::record_fs_change( 'delete-file', $abs, $backup );
		return array(
			'path'    => ELPHMCP_Filesystem_Guard::to_relative( $abs ),
			'deleted' => true,
			'backup'  => $backup ? ELPHMCP_Filesystem_Guard::to_relative( $backup ) : null,
		);
	}

	/**
	 * Record a filesystem mutation to the unified change ledger.
	 *
	 * @param string        $action write-file | edit-file | delete-file.
	 * @param string        $abs    Absolute target path.
	 * @param string|mixed  $backup Backup path ('' when the write created a new file).
	 */
	private static function record_fs_change( string $action, string $abs, $backup ): void {
		if ( ! class_exists( 'ELPHMCP_Change_Log' ) ) {
			return;
		}
		$rel     = ELPHMCP_Filesystem_Guard::to_relative( $abs );
		$rollback = ( '' === $backup )
			? array( 'type' => 'file-create', 'target_path' => $abs )
			: array( 'type' => 'file-backup', 'target_path' => $abs, 'backup_path' => (string) $backup );
		$verbs   = array( 'write-file' => 'Wrote', 'edit-file' => 'Edited', 'delete-file' => 'Deleted' );
		ELPHMCP_Change_Log::record( array(
			'domain'   => 'filesystem',
			'action'   => $action,
			'target'   => $rel,
			'summary'  => ( $verbs[ $action ] ?? 'Changed' ) . ' ' . $rel,
			'rollback' => $rollback,
		) );
	}

	/**
	 * Invalidate the OPcache entry for a freshly written or removed PHP file so the
	 * change takes effect on the next request instead of executing stale bytecode.
	 * Mirrors the guard already used in class-php-snippet-store / class-widget-store /
	 * themer/php/class-themer-php-store.
	 */
	private static function invalidate_php_opcache( string $abs ): void {
		if ( function_exists( 'opcache_invalidate' ) && '.php' === strtolower( substr( $abs, -4 ) ) ) {
			opcache_invalidate( $abs, true );
		}
	}
}
