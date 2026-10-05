<?php
/**
 * Admin Skills handler — provides zip download of all bundled skills for AI clients.
 *
 * @package ELPHMCP
 * @since   1.7.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Pro_Skills {

	/**
	 * Filename sent to the user.
	 */
	const DOWNLOAD_FILENAME = 'elphmcp-skills.zip';

	/**
	 * Action name used by admin-post.php.
	 */
	const ACTION = 'elphmcp_download_skills';

	/**
	 * Registers admin-post action.
	 */
	public function init(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle_download' ) );
	}

	/**
	 * URL for downloading the skills zip.
	 *
	 * @return string
	 */
	public static function download_url(): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION ),
			self::ACTION,
			'_elphmcp_nonce'
		);
	}

	/**
	 * Handles streaming the zip bundle of skills to the user.
	 */
	public function handle_download(): void {
		if (
			! isset( $_GET['_elphmcp_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_elphmcp_nonce'] ) ), self::ACTION )
		) {
			wp_die( esc_html__( 'Invalid request.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}

		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to download skills.', 'elphmcp' ), '', array( 'response' => 403 ) );
		}

		if ( ! class_exists( 'ZipArchive' ) ) {
			wp_die( esc_html__( 'The ZipArchive PHP extension is required to build the skills bundle.', 'elphmcp' ), '', array( 'response' => 500 ) );
		}

		$skills = ELPHMCP_Skill_Catalog::all();
		if ( empty( $skills ) ) {
			wp_die( esc_html__( 'No skills found to download.', 'elphmcp' ), '', array( 'response' => 404 ) );
		}

		$tmp = wp_tempnam( self::DOWNLOAD_FILENAME );
		if ( ! $tmp ) {
			wp_die( esc_html__( 'Could not create temporary file for the skills zip.', 'elphmcp' ), '', array( 'response' => 500 ) );
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			wp_die( esc_html__( 'Could not open temporary zip archive for writing.', 'elphmcp' ), '', array( 'response' => 500 ) );
		}

		// Add each discovered skill into the archive under its slug folder.
		foreach ( $skills as $slug => $skill ) {
			$skill_dir = $skill['dir'];
			$iterator  = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $skill_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::SELF_FIRST
			);

			foreach ( $iterator as $file_info ) {
				$abs_path = $file_info->getPathname();
				if ( 0 === strpos( $file_info->getFilename(), '.' ) ) {
					continue;
				}
				$rel_path = ltrim( substr( $abs_path, strlen( $skill_dir ) ), DIRECTORY_SEPARATOR . '/' );
				$zip_path = $slug . '/' . str_replace( DIRECTORY_SEPARATOR, '/', $rel_path );

				if ( $file_info->isDir() ) {
					$zip->addEmptyDir( $zip_path );
				} else {
					$zip->addFile( $abs_path, $zip_path );
				}
			}
		}

		$zip->close();

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . self::DOWNLOAD_FILENAME . '"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		header( 'X-Content-Type-Options: nosniff' );

		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		readfile( $tmp );
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		exit;
	}
}
