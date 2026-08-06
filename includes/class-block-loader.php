<?php
/**
 * Loads generated Gutenberg blocks from the sandbox manifest into the block
 * editor and the front end. Mirrors ELPHMCP_Widget_Loader's safety model
 * (manifest-only, path-containment-checked, hash-verified, shutdown-guarded)
 * for `block.json` + `render.php` pairs instead of a Widget_Base class.
 *
 * Two documented traps this class exists specifically to avoid:
 * (1) a `file:`-registered block's block.json cannot resolve editorScript/
 *     style URLs correctly for a sandbox living outside a plugin/theme, so
 *     every generated block shares ONE hand-written editor script
 *     (`assets/js/sandbox-block-editor.js`) attached to the WP_Block_Type
 *     object directly after registration, not via block.json.
 * (2) `render.php` must ECHO its output — WordPress wraps the include in its
 *     own ob_start()/require()/ob_get_clean() and ignores any return value
 *     (already the contract ELPHMCP_Block_Generator's output honors).
 *
 * @package ELPHMCP
 * @since   3.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @since 3.9.0
 */
class ELPHMCP_Block_Loader {

	const SHARED_SCRIPT_HANDLE = 'elphmcp-sandbox-block-editor';

	/**
	 * Whether the block builder feature is available to load. Mirrors
	 * ELPHMCP_Widget_Loader::has_access() — real license gating lives in the
	 * Pro overlay; this stub keeps the loader safe to call unconditionally.
	 *
	 * @return bool
	 */
	public static function has_access(): bool {
		return true;
	}

	/**
	 * Hooked from the bootstrap.
	 */
	public static function register_hooks(): void {
		add_action( 'init', array( __CLASS__, 'register_blocks' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor_assets' ) );
	}

	/**
	 * Registers every active generated block from the manifest.
	 */
	public static function register_blocks(): void {
		if ( ! self::has_access() || ! function_exists( 'register_block_type' ) || ! class_exists( 'ELPHMCP_Block_Store' ) ) {
			return;
		}

		$sandbox = wp_normalize_path( ELPHMCP_Sandbox_Paths::base_dir() );
		foreach ( ELPHMCP_Block_Store::instance()->read_manifest() as $entry ) {
			$post_id     = (int) ( $entry['post_id'] ?? 0 );
			$dir         = (string) ( $entry['dir'] ?? '' );
			$json_hash   = (string) ( $entry['json_hash'] ?? '' );
			$render_hash = (string) ( $entry['render_hash'] ?? '' );
			if ( $post_id <= 0 || '' === $dir ) {
				continue;
			}

			$abs_dir = wp_normalize_path( ELPHMCP_Sandbox_Paths::base_dir() . '/' . $dir );
			if ( 0 !== strpos( $abs_dir, $sandbox ) ) {
				continue; // Manifest tampering — path escapes the sandbox.
			}

			$json_path   = $abs_dir . '/block.json';
			$render_path = $abs_dir . '/render.php';
			if ( ! is_file( $json_path ) || ! is_file( $render_path ) ) {
				continue;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$json_contents = (string) file_get_contents( $json_path );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$render_contents = (string) file_get_contents( $render_path );
			if ( hash( 'sha256', $json_contents ) !== $json_hash || hash( 'sha256', $render_contents ) !== $render_hash ) {
				continue; // Tamper guard.
			}

			try {
				// A custom render_callback, rather than the default file-based
				// renderer WP would otherwise wire from block.json's `render` key,
				// so render.php's actual execution — which happens later, whenever
				// WP core composes this block into a page — is still wrapped in
				// the same fatal-isolation the widget loader gives widget.php.
				$block_type = register_block_type(
					$abs_dir,
					array(
						'render_callback' => function ( $attributes, $content, $block ) use ( $post_id, $render_path ) {
							try {
								ob_start();
								include $render_path; // Contract: render.php echoes, never returns.
								return (string) ob_get_clean();
							} catch ( \Throwable $e ) {
								ob_end_clean();
								ELPHMCP_Block_Store::instance()->mark_error( $post_id, $e->getMessage() );
								return '';
							}
						},
					)
				);
				if ( $block_type instanceof \WP_Block_Type ) {
					// Trap (1): attach the shared editor script directly on the
					// object rather than via block.json, since file: URL
					// resolution doesn't work for a sandbox outside a plugin/theme.
					$block_type->editor_script = self::SHARED_SCRIPT_HANDLE;
				}
			} catch ( \Throwable $e ) {
				ELPHMCP_Block_Store::instance()->mark_error( $post_id, $e->getMessage() );
			}
		}
	}

	/**
	 * Enqueues the one shared editor script (never per-block, never
	 * AI-generated) that reads each registered block's own `attributes` +
	 * `elphmcpControls` metadata to render generic Inspector controls and a
	 * <ServerSideRender> preview.
	 */
	public static function enqueue_editor_assets(): void {
		$path = ELPHMCP_DIR . 'assets/js/sandbox-block-editor.js';
		if ( ! is_file( $path ) || ! class_exists( 'ELPHMCP_Block_Store' ) ) {
			return;
		}

		$data = array();
		foreach ( ELPHMCP_Block_Store::instance()->read_manifest() as $entry ) {
			$block_name = (string) ( $entry['block_name'] ?? '' );
			$post_id    = (int) ( $entry['post_id'] ?? 0 );
			if ( '' === $block_name || $post_id <= 0 ) {
				continue;
			}
			$json = json_decode( ELPHMCP_Block_Store::instance()->get_asset( $post_id, 'block.json' ), true );
			$data[ $block_name ] = array(
				'controls' => is_array( $json['elphmcpControls'] ?? null ) ? $json['elphmcpControls'] : array(),
			);
		}

		wp_register_script(
			self::SHARED_SCRIPT_HANDLE,
			ELPHMCP_URL . 'assets/js/sandbox-block-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			(string) filemtime( $path ),
			true
		);
		wp_add_inline_script(
			self::SHARED_SCRIPT_HANDLE,
			'window.elphmcpBlocksData = ' . wp_json_encode( $data ) . ';',
			'before'
		);
		wp_enqueue_script( self::SHARED_SCRIPT_HANDLE );
	}
}
