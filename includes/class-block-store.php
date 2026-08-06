<?php
/**
 * Block Store — source-of-truth + sandbox for AI-generated Gutenberg blocks.
 *
 * Mirrors `ELPHMCP_Widget_Store`'s model (private CPT holds the spec, post
 * status is the activation flag, a derived manifest.json is what the loader
 * actually reads) but extends the newer `ELPHMCP_Sandbox_Store` base — the
 * widget store predates that base and duplicates its own path/file helpers;
 * this one reuses them. Singleton (`instance()`), per the existing (dead,
 * pre-built) Sandbox admin UI's call shape in
 * `includes/admin/views/sandbox/blocks.php`.
 *
 * Post status is the activation flag: `publish` = active (loaded by
 * ELPHMCP_Block_Loader), `draft` = inactive.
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
class ELPHMCP_Block_Store extends ELPHMCP_Sandbox_Store {

	const POST_TYPE       = 'elphmcp_block';
	const META_SPEC        = '_elphmcp_spec';
	const META_BLOCK_NAME  = '_elphmcp_block_name';
	const META_JSON_HASH   = '_elphmcp_json_hash';
	const META_RENDER_HASH = '_elphmcp_render_hash';
	const META_LAST_ERROR  = '_elphmcp_last_error';

	/** @var self|null */
	private static $instance = null;

	/**
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Registers the CPT. Hooked on `init`.
	 */
	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'author' ),
				'labels'              => array(
					'name' => __( 'ELPHMCP Custom Blocks', 'elphmcp' ),
				),
			)
		);
	}

	/**
	 * @return bool
	 */
	public static function user_has_access(): bool {
		return current_user_can( 'manage_options' );
	}

	// -------------------------------------------------------------------------
	// ELPHMCP_Sandbox_Store
	// -------------------------------------------------------------------------

	public function kind(): string {
		return 'block';
	}

	protected function sandbox_subdir(): string {
		return 'blocks';
	}

	protected function manifest_filename(): string {
		return 'blocks-manifest.json';
	}

	/**
	 * Relative directory (under the sandbox) holding a block's files.
	 *
	 * @param int $id Block post ID.
	 * @return string
	 */
	public function relative_block_dir( int $id ): string {
		return 'blocks/' . $id;
	}

	// -------------------------------------------------------------------------
	// CRUD
	// -------------------------------------------------------------------------

	/**
	 * Creates a new generated block from a validated spec.
	 *
	 * @param array $spec   Structured block spec.
	 * @param bool  $active Whether to activate immediately (default true).
	 * @return array|WP_Error Block summary on success.
	 */
	public function create( array $spec, bool $active = true ) {
		if ( ! self::user_has_access() ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to create blocks.', 'elphmcp' ) );
		}
		$ensured = $this->ensure_sandbox();
		if ( is_wp_error( $ensured ) ) {
			return $ensured;
		}

		$title = isset( $spec['meta']['title'] ) ? sanitize_text_field( (string) $spec['meta']['title'] ) : __( 'Custom Block', 'elphmcp' );

		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => $active ? 'publish' : 'draft',
				'post_title'  => $title,
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$written = $this->write_block( (int) $post_id, $spec );
		if ( is_wp_error( $written ) ) {
			wp_delete_post( (int) $post_id, true );
			return $written;
		}

		$this->rebuild_manifest();

		return $this->summary( (int) $post_id );
	}

	/**
	 * Updates an existing block's spec and regenerates its files.
	 *
	 * @param int   $post_id Block post ID.
	 * @param array $spec    New spec.
	 * @return array|WP_Error
	 */
	public function update( int $post_id, array $spec ) {
		if ( ! self::user_has_access() ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to update blocks.', 'elphmcp' ) );
		}
		$post = get_post( $post_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'Block not found.', 'elphmcp' ) );
		}
		$ensured = $this->ensure_sandbox();
		if ( is_wp_error( $ensured ) ) {
			return $ensured;
		}

		$title = isset( $spec['meta']['title'] ) ? sanitize_text_field( (string) $spec['meta']['title'] ) : $post->post_title;
		wp_update_post( array( 'ID' => $post_id, 'post_title' => $title ) );
		delete_post_meta( $post_id, self::META_LAST_ERROR );

		$written = $this->write_block( $post_id, $spec );
		if ( is_wp_error( $written ) ) {
			return $written;
		}

		$this->bump_version( $post_id );
		$this->rebuild_manifest();

		return $this->summary( $post_id );
	}

	/**
	 * Compiles + writes block.json and render.php, persisting meta. Shared by
	 * create() and update().
	 *
	 * @param int   $post_id Block post ID.
	 * @param array $spec    Block spec.
	 * @return true|WP_Error
	 */
	private function write_block( int $post_id, array $spec ) {
		if ( ! class_exists( 'ELPHMCP_Block_Generator' ) ) {
			return new WP_Error( 'elphmcp_pro_required', __( 'Block Builder requires ELPHMCP Pro.', 'elphmcp' ) );
		}
		$block_name = 'elphmcp-custom/block-' . $post_id;

		$json = ELPHMCP_Block_Generator::generate_block_json( $spec, $block_name );
		if ( is_wp_error( $json ) ) {
			return $json;
		}
		$render = ELPHMCP_Block_Generator::generate_render_php( $spec );
		if ( is_wp_error( $render ) ) {
			return $render;
		}

		$json_str = (string) wp_json_encode( $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		$dir = $this->artifact_dir( $post_id );
		if ( ! $this->write_file( $dir . '/block.json', $json_str ) ) {
			return new WP_Error( 'write_failed', __( 'Could not write block.json to the sandbox.', 'elphmcp' ) );
		}
		if ( ! $this->write_file( $dir . '/render.php', $render ) ) {
			return new WP_Error( 'write_failed', __( 'Could not write render.php to the sandbox.', 'elphmcp' ) );
		}

		update_post_meta( $post_id, self::META_SPEC, wp_slash( wp_json_encode( $spec ) ) );
		update_post_meta( $post_id, self::META_BLOCK_NAME, $block_name );
		update_post_meta( $post_id, self::META_JSON_HASH, hash( 'sha256', $json_str ) );
		update_post_meta( $post_id, self::META_RENDER_HASH, hash( 'sha256', $render ) );

		return true;
	}

	/**
	 * Activates or deactivates a block.
	 *
	 * @param int    $post_id Block post ID.
	 * @param string $status  'active' or 'draft'.
	 * @return array|WP_Error
	 */
	public function set_status( int $post_id, string $status ) {
		if ( ! self::user_has_access() ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to change block status.', 'elphmcp' ) );
		}
		$post = get_post( $post_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'Block not found.', 'elphmcp' ) );
		}

		$post_status = ( 'active' === $status ) ? 'publish' : 'draft';
		if ( 'publish' === $post_status && ! file_exists( $this->artifact_dir( $post_id ) . '/block.json' ) ) {
			return new WP_Error( 'missing_file', __( 'The generated block files are missing; update the block to regenerate them.', 'elphmcp' ) );
		}

		wp_update_post( array( 'ID' => $post_id, 'post_status' => $post_status ) );
		$this->rebuild_manifest();

		return $this->summary( $post_id );
	}

	/**
	 * Deletes a block: removes the CPT post, sandbox files, and manifest entry.
	 *
	 * @param int $post_id Block post ID.
	 * @return array|WP_Error
	 */
	public function delete( int $post_id ) {
		if ( ! self::user_has_access() ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to delete blocks.', 'elphmcp' ) );
		}
		$post = get_post( $post_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'Block not found.', 'elphmcp' ) );
		}

		$this->rmdir_recursive( $this->artifact_dir( $post_id ) );
		wp_delete_post( $post_id, true );
		$this->rebuild_manifest();

		return array(
			'success'  => true,
			'block_id' => $post_id,
		);
	}

	/**
	 * Flags a block as having crashed during load and deactivates it. Called
	 * by the loader's shutdown handler.
	 *
	 * @param int    $post_id Block post ID.
	 * @param string $error   Captured error message.
	 */
	public function mark_error( int $post_id, string $error ): void {
		update_post_meta( $post_id, self::META_LAST_ERROR, sanitize_text_field( $error ) );
		wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
		$this->rebuild_manifest();
	}

	// -------------------------------------------------------------------------
	// Read
	// -------------------------------------------------------------------------

	/**
	 * @param int $post_id Block post ID.
	 * @return array|null
	 */
	public function get_spec( int $post_id ): ?array {
		$raw = get_post_meta( $post_id, self::META_SPEC, true );
		if ( empty( $raw ) ) {
			return null;
		}
		$spec = json_decode( $raw, true );
		return is_array( $spec ) ? $spec : null;
	}

	/**
	 * @param int $post_id Block post ID.
	 * @return array|WP_Error
	 */
	public function summary( int $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'not_found', __( 'Block not found.', 'elphmcp' ) );
		}
		return array(
			'block_id'   => (int) $post_id,
			'title'      => (string) $post->post_title,
			'block_name' => (string) get_post_meta( $post_id, self::META_BLOCK_NAME, true ),
			'status'     => ( 'publish' === $post->post_status ) ? 'active' : 'draft',
			'last_error' => (string) get_post_meta( $post_id, self::META_LAST_ERROR, true ),
			'updated'    => (string) $post->post_modified,
		);
	}

	/**
	 * Returns one of a block's generated assets by filename.
	 *
	 * @param int    $post_id Block post ID.
	 * @param string $name    'block.json' or 'render.php'.
	 * @return string
	 */
	public function get_asset( int $post_id, string $name ): string {
		if ( ! in_array( $name, array( 'block.json', 'render.php' ), true ) ) {
			return '';
		}
		return $this->read_file( $this->artifact_dir( $post_id ) . '/' . $name );
	}

	/**
	 * Lists generated blocks.
	 *
	 * @param string $status 'active' | 'draft' | 'any'.
	 * @return array<int,array>
	 */
	public function list_blocks( string $status = 'any' ): array {
		$post_status = 'any';
		if ( 'active' === $status ) {
			$post_status = 'publish';
		} elseif ( 'draft' === $status ) {
			$post_status = 'draft';
		}

		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => $post_status,
				'posts_per_page' => 200,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		$out = array();
		foreach ( $query->posts as $post ) {
			$summary = $this->summary( (int) $post->ID );
			if ( ! is_wp_error( $summary ) ) {
				$out[] = $summary;
			}
		}
		return $out;
	}

	// -------------------------------------------------------------------------
	// Manifest
	// -------------------------------------------------------------------------

	/**
	 * Rebuilds blocks-manifest.json from the active (published) blocks.
	 */
	public function rebuild_manifest(): void {
		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'no_found_rows'  => true,
			)
		);

		$entries = array();
		foreach ( $query->posts as $post ) {
			$post_id   = (int) $post->ID;
			$entries[] = array(
				'post_id'     => $post_id,
				'block_name'  => (string) get_post_meta( $post_id, self::META_BLOCK_NAME, true ),
				'dir'         => $this->relative_block_dir( $post_id ),
				'json_hash'   => (string) get_post_meta( $post_id, self::META_JSON_HASH, true ),
				'render_hash' => (string) get_post_meta( $post_id, self::META_RENDER_HASH, true ),
			);
		}

		$this->ensure_sandbox();
		$this->write_file( $this->manifest_path(), (string) wp_json_encode( $entries ) );
	}

	/**
	 * @return array<int,array>
	 */
	public function read_manifest(): array {
		$path = $this->manifest_path();
		if ( ! file_exists( $path ) ) {
			return array();
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$raw  = (string) file_get_contents( $path );
		$data = json_decode( $raw, true );
		return is_array( $data ) ? $data : array();
	}

	// -------------------------------------------------------------------------
	// ELPHMCP_Sandbox_Artifact (cloud bundle export/import)
	// -------------------------------------------------------------------------

	/**
	 * @param int $id Block post ID.
	 * @return array<string,string>
	 */
	private function assets( int $id ): array {
		return array(
			'block.json' => $this->get_asset( $id, 'block.json' ),
			'render.php' => $this->get_asset( $id, 'render.php' ),
		);
	}

	/**
	 * @param int $id Block post ID.
	 * @return string
	 */
	public function checksum( int $id ): string {
		return ELPHMCP_Sandbox_Bundle::checksum( $this->assets( $id ) );
	}

	/**
	 * @param int $id Block post ID.
	 * @return array|WP_Error
	 */
	public function to_bundle( int $id ) {
		$summary = $this->summary( $id );
		if ( is_wp_error( $summary ) ) {
			return $summary;
		}
		$spec = $this->get_spec( $id ) ?? array();
		$sm   = $this->sync_meta( $id );
		return ELPHMCP_Sandbox_Bundle::build(
			'block',
			$sm['uuid'],
			array(
				'title'       => (string) ( $summary['title'] ?? '' ),
				'description' => '',
				'author'      => (string) ( wp_get_current_user()->user_login ?? '' ),
				'license'     => 'GPL-2.0-or-later',
			),
			$spec,
			$this->assets( $id ),
			max( 1, $sm['version'] ),
			$sm['updated_at'] ?: gmdate( 'c' )
		);
	}

	/**
	 * Imports a bundle as a NEW draft block (never overwrites an existing one).
	 *
	 * @param array $bundle Bundle envelope.
	 * @return int|WP_Error New local block post ID.
	 */
	public function apply_bundle( array $bundle ) {
		$valid = ELPHMCP_Sandbox_Bundle::validate( $bundle );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		if ( 'block' !== $bundle['kind'] ) {
			return new WP_Error( 'kind_mismatch', __( 'Bundle is not a block.', 'elphmcp' ) );
		}
		$res = $this->create( is_array( $bundle['spec'] ) ? $bundle['spec'] : array(), false );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$new_id = (int) $res['block_id'];
		update_post_meta( $new_id, self::META_UUID, sanitize_text_field( (string) $bundle['uuid'] ) );
		update_post_meta( $new_id, self::META_ORIGIN, 'imported' );
		return $new_id;
	}

	// -------------------------------------------------------------------------
	// Uninstall
	// -------------------------------------------------------------------------

	/**
	 * Deletes all generated blocks and removes their sandbox files. Called
	 * from the plugin's uninstall handler.
	 */
	public function uninstall_cleanup(): void {
		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $query->posts as $id ) {
			wp_delete_post( (int) $id, true );
		}
		$this->rmdir_recursive( $this->subdir_path() );
	}
}
