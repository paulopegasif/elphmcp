<?php
/**
 * Filesystem safety guard: confines every path to ABSPATH, protects critical
 * files, backs up before destructive writes, audits, and caps sizes.
 *
 * This is the security boundary for the filesystem tools. resolve_path() is the
 * one chokepoint that makes "inside the WordPress install only" true.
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
class ELPHMCP_Filesystem_Guard {

	const MAX_READ_BYTES  = 5242880; // 5 MB
	const MAX_WRITE_BYTES = 5242880; // 5 MB
	const AUDIT_OPTION    = 'elphmcp_fs_audit_log';
	const AUDIT_MAX       = 200;
	const BACKUP_DIR      = 'elphmcp-fs-backups';

	/**
	 * Confine a path to $root (defaults to ABSPATH). Returns the canonical
	 * absolute path, or WP_Error when the path is invalid or escapes the root.
	 *
	 * @param string      $path
	 * @param string|null $root Defaults to ABSPATH; a parameter only for tests.
	 * @return string|\WP_Error
	 */
	public static function resolve_path( string $path, ?string $root = null ) {
		$root = ( null === $root ) ? ABSPATH : $root;

		if ( '' === $path || false !== strpos( $path, "\0" ) ) {
			return new \WP_Error( 'invalid_path', __( 'Invalid file path.', 'elphmcp' ) );
		}

		$is_abs = ( '/' === $path[0] ) || ( '\\' === $path[0] ) || 1 === preg_match( '#^[A-Za-z]:[\\\\/]#', $path );
		$candidate = $is_abs ? $path : rtrim( $root, '/\\' ) . DIRECTORY_SEPARATOR . ltrim( $path, '/\\' );

		$real = realpath( $candidate );
		if ( false === $real ) {
			// A dangling symlink: realpath() fails, yet writing to it creates the
			// target, which may be outside the root.
			if ( is_link( $candidate ) ) {
				return new \WP_Error( 'outside_root', __( 'Path is outside the WordPress installation.', 'elphmcp' ) );
			}
			$parent = realpath( dirname( $candidate ) );
			if ( false === $parent ) {
				return new \WP_Error( 'parent_missing', __( 'The target directory does not exist.', 'elphmcp' ) );
			}
			$real = $parent . DIRECTORY_SEPARATOR . basename( $candidate );
		}

		$root_real = realpath( $root );
		if ( false === $root_real ) {
			return new \WP_Error( 'bad_root', __( 'Filesystem root is unavailable.', 'elphmcp' ) );
		}

		$real_n = rtrim( $real, '/\\' );
		$root_n = rtrim( $root_real, '/\\' );
		if ( $real_n !== $root_n && 0 !== strpos( $real_n, $root_n . DIRECTORY_SEPARATOR ) ) {
			return new \WP_Error( 'outside_root', __( 'Path is outside the WordPress installation.', 'elphmcp' ) );
		}
		return $real;
	}

	/**
	 * Whether a path is write/delete-protected (wp-config.php / .htaccess).
	 *
	 * @param string $abs
	 * @return bool
	 */
	public static function is_protected( string $abs ): bool {
		$base      = strtolower( basename( $abs ) );
		$protected = array( 'wp-config.php', '.htaccess' );
		/** Filter the write/delete-protected basenames. */
		$protected = (array) apply_filters( 'elphmcp_fs_protected_paths', $protected, $abs );
		return in_array( $base, array_map( 'strtolower', $protected ), true );
	}

	/**
	 * Secret-bearing filenames read-file / search-files must never return.
	 *
	 * `.htaccess` is deliberately absent: it is not a secret, and it stays
	 * readable.
	 *
	 * @var string[]
	 */
	const READ_PROTECTED = array(
		'wp-config.php',        // DB credentials and auth salts.
		'wp-config-local.php',  // Bedrock and several hosting stacks.
		'.env',                 // Bedrock, Docker, most containerized setups.
		'.htpasswd',
		'auth.json',            // Composer HTTP-basic tokens.
		'.netrc',
		'id_rsa',
		'id_ed25519',
	);

	/**
	 * Whether a path is READ-protected — its contents hold site secrets and must
	 * not be returned by read-file / search-files.
	 *
	 * Matching is on the basename, plus two prefix rules that catch the copies a
	 * real site accumulates. `wp-config.php.bak`, `.save`, `.old` and editor
	 * swap files are as sensitive as the original and turn up constantly on
	 * migrated or previously-compromised installs, and anything inside a `.git`
	 * directory can carry a `https://user:token@…` remote.
	 *
	 * Filterable so an admin can add site-specific files.
	 *
	 * @param string $abs
	 * @return bool
	 */
	public static function is_read_protected( string $abs ): bool {
		$base      = strtolower( basename( $abs ) );
		// A copy kept by backup() is as secret as the file it was taken from.
		if ( self::is_backup( $abs ) && preg_match( '/-(\.env|\.htpasswd|auth\.json|\.netrc|id_rsa|id_ed25519)(\..*)?\.bak$/', $base ) ) {
			return true;
		}
		$protected = self::READ_PROTECTED;
		/** Filter the read-protected basenames. */
		$protected = (array) apply_filters( 'elphmcp_fs_read_protected_paths', $protected, $abs );

		if ( in_array( $base, array_map( 'strtolower', $protected ), true ) ) {
			return true;
		}

		// wp-config.php.bak / .save / .old / .swp, and wp-config-*.php variants.
		if ( 0 === strpos( $base, '.env.' ) || 0 === strpos( $base, 'wp-config.' ) || 0 === strpos( $base, 'wp-config-' ) ) {
			return true;
		}

		// Anything under a .git directory: config carries remotes with tokens.
		$norm = strtolower( str_replace( '\\', '/', $abs ) );
		if ( false !== strpos( $norm, '/.git/' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Deny files for a folder of private copies. Apache and IIS read them; nginx
	 * ignores both, so a folder that must stay private also needs a name that
	 * cannot be guessed.
	 *
	 * @since 0.1.12
	 * @param string $dir Folder.
	 */
	public static function deny_web_access( string $dir ): void {
		$files = array(
			'.htaccess'  => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><security><authorization><remove users=\"*\" roles=\"\" verbs=\"\" /><add accessType=\"Deny\" users=\"*\" /></authorization></security></system.webServer></configuration>\n",
			'index.html' => '',
		);
		foreach ( $files as $name => $body ) {
			if ( ! is_file( $dir . '/' . $name ) ) {
				@file_put_contents( $dir . '/' . $name, $body ); // phpcs:ignore
			}
		}
	}

	/** Folder for the copies, under wp-content, named from the site's auth salt. */
	public static function backup_dir(): string {
		return rtrim( WP_CONTENT_DIR, '/\\' ) . '/' . self::BACKUP_DIR . '-' . substr( hash_hmac( 'sha256', self::BACKUP_DIR, (string) wp_salt( 'auth' ) ), 0, 20 );
	}

	/**
	 * The current location of a copy. Copies taken before 0.1.12 were moved out of
	 * uploads, and History still stores their old path.
	 *
	 * @param string $path Stored path.
	 * @return string
	 */
	public static function locate_backup( string $path ): string {
		if ( '' === $path || is_file( $path ) ) {
			return $path;
		}
		$moved = self::backup_dir() . '/' . basename( $path ) . '.bak';
		return is_file( $moved ) ? $moved : $path;
	}

	/** Move the copies out of the old, guessable uploads folder. Runs once per update. */
	public static function migrate_legacy_backups(): void {
		$uploads = wp_upload_dir( null, false );
		$old     = rtrim( (string) ( $uploads['basedir'] ?? '' ), '/\\' ) . '/' . self::BACKUP_DIR;
		if ( ! is_dir( $old ) ) {
			return;
		}
		$dir = self::backup_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return;
		}
		self::deny_web_access( $dir );
		foreach ( (array) glob( $old . '/*' ) as $file ) {
			if ( is_file( $file ) && 'index.html' !== basename( $file ) ) {
				@rename( $file, $dir . '/' . basename( $file ) . '.bak' ); // phpcs:ignore
			}
		}
	}

	/** Whether a path is inside the folder of copies. */
	public static function is_backup( string $abs ): bool {
		$dir = realpath( self::backup_dir() );
		return false !== $dir && 0 === strpos( $abs, $dir . DIRECTORY_SEPARATOR );
	}

	/**
	 * Pure: a sanitized, timestamped backup filename for a relative path.
	 *
	 * @param string $rel       Path relative to ABSPATH.
	 * @param string $timestamp e.g. gmdate('Ymd-His').
	 * @return string
	 */
	public static function backup_name( string $rel, string $timestamp ): string {
		$flat = str_replace( array( '/', '\\' ), '-', ltrim( $rel, '/\\' ) );
		$flat = preg_replace( '/[^A-Za-z0-9._-]/', '-', $flat );
		return $timestamp . '-' . $flat;
	}

	/**
	 * Pure: is $content valid UTF-8 text (vs binary)?
	 *
	 * @param string $content
	 * @return bool
	 */
	public static function is_utf8( string $content ): bool {
		if ( '' === $content ) {
			return true;
		}
		if ( false !== strpos( $content, "\0" ) ) {
			return false;
		}
		return (bool) preg_match( '//u', $content );
	}

	/**
	 * Pure: gate write/edit/delete on the edit_files capability + DISALLOW_FILE_EDIT.
	 *
	 * @param bool $can_edit_files
	 * @param bool $disallow_file_edit
	 * @return true|\WP_Error
	 */
	public static function check_writes( bool $can_edit_files, bool $disallow_file_edit ) {
		if ( $disallow_file_edit ) {
			return new \WP_Error( 'file_edit_disabled', __( 'File editing is disabled on this site (DISALLOW_FILE_EDIT).', 'elphmcp' ) );
		}
		if ( ! $can_edit_files ) {
			return new \WP_Error( 'file_edit_disabled', __( 'You do not have permission to edit files.', 'elphmcp' ) );
		}
		return true;
	}

	/**
	 * Live wrapper: gate writes from the current request context.
	 *
	 * @return true|\WP_Error
	 */
	public static function writes_allowed() {
		return self::check_writes(
			current_user_can( 'edit_files' ),
			defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT
		);
	}

	/**
	 * Path relative to ABSPATH (for display/log).
	 *
	 * @param string $abs
	 * @return string
	 */
	public static function to_relative( string $abs ): string {
		$root = rtrim( (string) realpath( ABSPATH ), '/\\' );
		$abs_n = $abs;
		if ( '' !== $root && 0 === strpos( $abs_n, $root ) ) {
			$abs_n = ltrim( substr( $abs_n, strlen( $root ) ), '/\\' );
		}
		return str_replace( '\\', '/', $abs_n );
	}

	/**
	 * Copy a file to a timestamped backup in a private folder under wp-content.
	 * Returns the backup absolute path, '' if the source doesn't exist yet
	 * (a create, not an overwrite), or WP_Error on failure.
	 *
	 * @param string $abs
	 * @return string|\WP_Error
	 */
	public static function backup( string $abs ) {
		if ( ! is_file( $abs ) ) {
			return '';
		}
		// Deleting or changing a copy must not make another copy of it.
		if ( self::is_backup( (string) realpath( $abs ) ) ) {
			return '';
		}
		$dir = self::backup_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return new \WP_Error( 'backup_dir', __( 'Could not create the backup directory.', 'elphmcp' ) );
		}
		self::deny_web_access( $dir );
		// .bak: no web server runs a copy of a PHP file.
		$dest = $dir . '/' . self::backup_name( self::to_relative( $abs ), gmdate( 'Ymd-His' ) ) . '.bak';
		if ( ! copy( $abs, $dest ) ) {
			return new \WP_Error( 'backup_failed', __( 'Could not back up the file before writing.', 'elphmcp' ) );
		}
		return $dest;
	}

	/**
	 * Append a write/delete to the capped audit log option.
	 *
	 * @param string $op
	 * @param string $abs
	 * @return void
	 */
	public static function log( string $op, string $abs ): void {
		$log = get_option( self::AUDIT_OPTION, array() );
		if ( ! is_array( $log ) ) {
			$log = array();
		}
		$log[] = array(
			'op'   => $op,
			'path' => self::to_relative( $abs ),
			'user' => get_current_user_id(),
			'time' => time(),
		);
		if ( count( $log ) > self::AUDIT_MAX ) {
			$log = array_slice( $log, -self::AUDIT_MAX );
		}
		update_option( self::AUDIT_OPTION, $log, false );
	}
}
