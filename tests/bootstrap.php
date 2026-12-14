<?php
/**
 * Standalone PHPUnit bootstrap for the public test suite.
 *
 * The project's main phpunit.xml points at the private pro/tests submodule,
 * which outside contributors cannot fetch. This bootstrap is a self-contained
 * WordPress + ACF stub harness so the public tests run with plain PHPUnit:
 *
 *     vendor/bin/phpunit -c tests/phpunit.xml
 *
 * Stubs are driven by the $GLOBALS['elphmcp_test'] fixture array, reset per test
 * via elphmcp_test_reset().
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/wordpress/' );
}
if ( ! defined( 'ELPHMCP_DIR' ) ) {
	define( 'ELPHMCP_DIR', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'WP_CONTENT_DIR' ) ) {
	define( 'WP_CONTENT_DIR', sys_get_temp_dir() . '/wordpress/wp-content' );
}

defined( 'DAY_IN_SECONDS' ) || define( 'DAY_IN_SECONDS', 86400 );
defined( 'WEEK_IN_SECONDS' ) || define( 'WEEK_IN_SECONDS', 604800 );

/**
 * Resets the shared stub fixture. Call from setUp().
 */
function elphmcp_test_reset(): void {
	$GLOBALS['elphmcp_test'] = array(
		'caps'               => array( 'edit_posts', 'manage_options' ),
		'post_caps'          => array(),   // post_id => bool for edit_post checks.
		'acf_pro'            => true,
		'field_groups'       => array(),   // Every group, keyed numerically.
		'groups_for_post'    => array(),   // post_id => group arrays (location match).
		'group_fields'       => array(),   // group_key => top-level field arrays.
		'fields_by_key'      => array(),   // field_key => field array (acf_get_field).
		'field_objects'      => array(),   // target => name => field object (options targets).
		'values'             => array(),   // target => field_key => stored value.
		'update_field_calls' => array(),   // Recorded [key, value, target] triples.
		'imported_groups'    => array(),
		'updated_groups'     => array(),
		'updated_fields'     => array(),
		'posts'              => array(),   // post_id => post-ish object.
		'post_meta'          => array(),   // post_id => key => value.
		'terms'              => array(),   // term_id => term-ish object.
		'term_meta'          => array(),   // term_id => key => value.
		'attachments'        => array(),   // attachment_id => url.
		'thumbnails'         => array(),   // post_id => attachment_id.
		'aioseo_posts'       => array(),   // post_id => aioseo_posts row (assoc array).
		'aioseo_terms'       => array(),   // term_id => aioseo_terms row (assoc array).
		'options_pages'      => array(),
		'abilities'          => array(),   // name => registration args.
		'options'            => array(),   // option name => value (get_option/update_option).
		'cpt_tax_supported'  => true,      // Toggles the ACF 6.1+ CPT/tax API stubs.
		'acf_post_types'     => array(),   // key/ID => acf-post-type definition.
		'acf_taxonomies'     => array(),   // key/ID => acf-taxonomy definition.
		'existing_types'     => array( 'wpforms', 'metform-form', 'srf_form', 'sureforms', 'forminator_forms' ),   // slugs seen as already-registered post types.
		'existing_taxes'     => array(),   // slugs seen as already-registered taxonomies.
		'imported_types'     => array(),   // recorded acf_import_post_type() args.
		'imported_taxes'     => array(),   // recorded acf_import_taxonomy() args.
		'updated_internal'   => array(),   // recorded acf_update_internal_post_type() args.
		'hooks'              => array(),   // hook => priority => callbacks (add_action/do_action).
		'current_user_id'    => 1,
	);
}
elphmcp_test_reset();

// ---------------------------------------------------------------------------
// Minimal WordPress stubs
// ---------------------------------------------------------------------------

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $code;
		private $message;
		public function __construct( $code = '', $message = '' ) {
			$this->code    = $code;
			$this->message = $message;
		}
		public function get_error_code() {
			return $this->code;
		}
		public function get_error_message() {
			return $this->message;
		}
	}
}

if ( ! class_exists( 'WP_Post' ) ) {
	// Mirrors core WP_Post's declared properties so tests neither trip PHP 8.2+
	// dynamic-property deprecations nor read properties core always has.
	class WP_Post {
		public $ID                    = 0;
		public $post_author           = '0';
		public $post_date             = '0000-00-00 00:00:00';
		public $post_date_gmt         = '0000-00-00 00:00:00';
		public $post_content          = '';
		public $post_title            = '';
		public $post_excerpt          = '';
		public $post_status           = 'publish';
		public $comment_status        = 'open';
		public $ping_status           = 'open';
		public $post_password         = '';
		public $post_name             = '';
		public $to_ping               = '';
		public $pinged                = '';
		public $post_modified         = '0000-00-00 00:00:00';
		public $post_modified_gmt     = '0000-00-00 00:00:00';
		public $post_content_filtered = '';
		public $post_parent           = 0;
		public $guid                  = '';
		public $menu_order            = 0;
		public $post_type             = 'post';
		public $post_mime_type        = '';
		public $comment_count         = '0';
		public $filter;
		public function __construct( array $props = array() ) {
			foreach ( $props as $k => $v ) {
				$this->$k = $v;
			}
		}
	}
}

if ( ! class_exists( 'WP_Query' ) ) {
	class WP_Query {
		public $posts = array();
		public function __construct( array $args = array() ) {
			$post_type   = $args['post_type'] ?? 'post';
			$post_status = $args['post_status'] ?? 'any';
			$found       = array();
			foreach ( $GLOBALS['elphmcp_test']['posts'] as $post ) {
				$match_type   = 'any' === $post_type || $post->post_type === $post_type;
				$status_val   = $post->post_status ?? 'publish';
				$match_status = 'any' === $post_status
					|| $status_val === $post_status
					|| ( is_array( $post_status ) && in_array( $status_val, $post_status, true ) );

				if ( $match_type && $match_status ) {
					$found[] = $post;
				}
			}
			$this->posts = $found;
		}
	}
}

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function wp_mkdir_p( $target ): bool {
	if ( ! is_dir( $target ) ) {
		return @mkdir( $target, 0777, true );
	}
	return true;
}

function wp_normalize_path( $path ): string {
	$path = str_replace( '\\', '/', (string) $path );
	return preg_replace( '|/+|', '/', $path );
}

function wp_insert_post( $postarr, $wp_error = false ) {
	static $auto_id = 100;
	$id             = isset( $postarr['ID'] ) && (int) $postarr['ID'] > 0 ? (int) $postarr['ID'] : ++$auto_id;
	$post           = new WP_Post(
		array_merge(
			array(
				'ID'          => $id,
				'post_title'  => $postarr['post_title'] ?? '',
				'post_type'   => $postarr['post_type'] ?? 'post',
				'post_status' => $postarr['post_status'] ?? 'publish',
			),
			(array) $postarr
		)
	);
	$GLOBALS['elphmcp_test']['posts'][ $id ] = $post;
	return $id;
}

function wp_update_post( $postarr, $wp_error = false ) {
	return wp_insert_post( $postarr, $wp_error );
}

function wp_delete_post( $postid, $force_delete = false ) {
	$postid  = (int) $postid;
	$existed = isset( $GLOBALS['elphmcp_test']['posts'][ $postid ] ) || isset( $GLOBALS['elphmcp_nav']['items'][ $postid ] );
	unset( $GLOBALS['elphmcp_test']['posts'][ $postid ], $GLOBALS['elphmcp_nav']['items'][ $postid ], $GLOBALS['elphmcp_nav']['item_menu'][ $postid ] );
	return $existed ? new WP_Post( array( 'ID' => $postid ) ) : false;
}

if ( ! function_exists( 'wp_get_current_user' ) ) {
	function wp_get_current_user() {
		return (object) array(
			'user_login' => 'admin',
			'ID'         => 1,
		);
	}
}

if ( ! function_exists( 'wp_generate_uuid4' ) ) {
	function wp_generate_uuid4(): string {
		return sprintf(
			'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			mt_rand( 0, 0xffff ),
			mt_rand( 0, 0xffff ),
			mt_rand( 0, 0xffff ),
			mt_rand( 0, 0x0fff ) | 0x4000,
			mt_rand( 0, 0x3fff ) | 0x8000,
			mt_rand( 0, 0xffff ),
			mt_rand( 0, 0xffff ),
			mt_rand( 0, 0xffff )
		);
	}
}

if ( ! function_exists( 'wp_slash' ) ) {
	function wp_slash( $value ) {
		if ( is_array( $value ) ) {
			return array_map( 'wp_slash', $value );
		}
		return addslashes( (string) $value );
	}
}

if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( array $args = array() ): array {
		$post_type   = $args['post_type'] ?? 'post';
		$post_status = $args['post_status'] ?? 'publish';
		$found       = array();
		foreach ( $GLOBALS['elphmcp_test']['posts'] as $post ) {
			$match_type = 'any' === $post_type
				|| $post->post_type === $post_type
				|| ( is_array( $post_type ) && in_array( $post->post_type, (array) $post_type, true ) );

			$status_val   = $post->post_status ?? 'publish';
			$match_status = 'any' === $post_status
				|| $status_val === $post_status
				|| ( is_array( $post_status ) && in_array( $status_val, (array) $post_status, true ) );

			if ( $match_type && $match_status ) {
				$found[] = $post;
			}
		}
		return $found;
	}
}

if ( ! class_exists( 'GFAPI' ) ) {
	class GFAPI {
		public static function get_forms() {
			return array();
		}
		public static function get_form( $id ) {
			return array(
				'id'            => $id,
				'title'         => 'Test Form',
				'fields'        => array(),
				'notifications' => array(),
			);
		}
		public static function update_form( $form ) {
			return true;
		}
	}
}

function get_post_status( $postid ) {
	$postid = (int) ( is_object( $postid ) ? ( $postid->ID ?? 0 ) : $postid );
	return $GLOBALS['elphmcp_test']['posts'][ $postid ]->post_status ?? 'draft';
}

if ( ! function_exists( 'get_post' ) ) {
	function get_post( $postid = null ) {
		if ( $postid instanceof WP_Post ) {
			return $postid;
		}
		$postid = (int) $postid;
		return $GLOBALS['elphmcp_test']['posts'][ $postid ] ?? null;
	}
}

function absint( $value ): int {
	return abs( (int) $value );
}

function wp_list_pluck( $list, $field, $index_key = null ) {
	$out = array();
	foreach ( (array) $list as $key => $item ) {
		$value = is_object( $item ) ? ( $item->$field ?? null ) : ( $item[ $field ] ?? null );
		if ( null === $index_key ) {
			$out[] = $value;
			continue;
		}
		$idx         = is_object( $item ) ? ( $item->$index_key ?? $key ) : ( $item[ $index_key ] ?? $key );
		$out[ $idx ] = $value;
	}
	return $out;
}

function sanitize_text_field( $value ): string {
	return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $value ) ) );
}

function sanitize_key( $value ): string {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}

function esc_html( $value ): string {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $value ): string {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $value ): string {
	return filter_var( (string) $value, FILTER_SANITIZE_URL );
}

function wp_kses_post( $value ): string {
	return (string) $value;
}

function esc_url_raw( $value ): string {
	return (string) $value;
}

function get_option( $name, $default = false ) {
	return $GLOBALS['elphmcp_test']['options'][ $name ] ?? $default;
}

function update_option( $name, $value, $autoload = null ): bool {
	$GLOBALS['elphmcp_test']['options'][ $name ] = $value;
	return true;
}

function wp_json_encode( $data, $options = 0, $depth = 512 ) {
	return json_encode( $data, $options, $depth );
}

if ( ! function_exists( 'wp_trim_words' ) ) {
	function wp_trim_words( $text, $num_words = 55, $more = null ) {
		$words = preg_split( '/\s+/', trim( (string) $text ) );
		if ( count( $words ) > $num_words ) {
			return implode( ' ', array_slice( $words, 0, $num_words ) ) . ( $more ?? '...' );
		}
		return $text;
	}
}

// ---------------------------------------------------------------------------
// Hook registry. Real enough that code under test can register a callback and
// see it fire — a no-op stub would let a broken do_action() pass silently.
// ---------------------------------------------------------------------------

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): bool {
	$GLOBALS['elphmcp_test']['hooks'][ $hook ][ $priority ][] = $callback;
	return true;
}

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): bool {
	return add_action( $hook, $callback, $priority, $accepted_args );
}

function do_action( $hook, ...$args ): void {
	$registered = $GLOBALS['elphmcp_test']['hooks'][ $hook ] ?? array();
	ksort( $registered );
	foreach ( $registered as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			call_user_func_array( $callback, $args );
		}
	}
}

function apply_filters( $hook, $value, ...$args ) {
	$registered = $GLOBALS['elphmcp_test']['hooks'][ $hook ] ?? array();
	ksort( $registered );
	foreach ( $registered as $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$value = call_user_func_array( $callback, array_merge( array( $value ), $args ) );
		}
	}
	return $value;
}

function has_action( $hook, $callback = false ) {
	$registered = $GLOBALS['elphmcp_test']['hooks'][ $hook ] ?? array();
	foreach ( $registered as $priority => $callbacks ) {
		foreach ( $callbacks as $registered_callback ) {
			if ( false === $callback ) {
				return true;
			}
			if ( $registered_callback === $callback ) {
				return $priority;
			}
		}
	}
	return false;
}

function __return_true(): bool {
	return true;
}

function __return_false(): bool {
	return false;
}

function get_current_user_id(): int {
	return (int) ( $GLOBALS['elphmcp_test']['current_user_id'] ?? 0 );
}

function current_user_can( $cap, $object_id = null ): bool {
	if ( 'edit_post' === $cap ) {
		$map = $GLOBALS['elphmcp_test']['post_caps'];
		if ( array_key_exists( (int) $object_id, $map ) ) {
			return (bool) $map[ (int) $object_id ];
		}
		return in_array( 'edit_posts', $GLOBALS['elphmcp_test']['caps'], true );
	}
	return in_array( $cap, $GLOBALS['elphmcp_test']['caps'], true );
}

function get_post( $post_id ) {
	return $GLOBALS['elphmcp_test']['posts'][ (int) $post_id ] ?? null;
}

function get_permalink( $post = null ): string {
	return 'http://example.test/?p=' . ( is_object( $post ) ? (int) $post->ID : (int) $post );
}

function admin_url( $path = '' ): string {
	return 'http://example.test/wp-admin/' . $path;
}

// ---------------------------------------------------------------------------
// Post-meta / attachment / content stubs (fixture-driven — used by the SEO
// and Accessibility toolkits).
// ---------------------------------------------------------------------------

function get_post_meta( $post_id, $key = '', $single = false ) {
	$all = $GLOBALS['elphmcp_test']['post_meta'][ (int) $post_id ] ?? array();
	if ( '' === $key ) {
		return $all;
	}
	$value = $all[ $key ] ?? '';
	return $single ? $value : array( $value );
}

function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['elphmcp_test']['post_meta'][ (int) $post_id ][ $key ] = $value;
	return true;
}

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $name ) {
		return $GLOBALS['elphmcp_test']['options'][ '_transient_' . $name ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $name, $value, $expiration = 0 ) {
		$GLOBALS['elphmcp_test']['options'][ '_transient_' . $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $name ) {
		unset( $GLOBALS['elphmcp_test']['options'][ '_transient_' . $name ] );
		return true;
	}
}

function delete_post_meta( $post_id, $key, $value = '' ) {
	$existed = isset( $GLOBALS['elphmcp_test']['post_meta'][ (int) $post_id ][ $key ] );
	unset( $GLOBALS['elphmcp_test']['post_meta'][ (int) $post_id ][ $key ] );
	return $existed;
}

function get_post_type( $post = null ) {
	$id = is_object( $post ) ? (int) $post->ID : (int) $post;
	$p  = $GLOBALS['elphmcp_test']['posts'][ $id ] ?? null;
	return $p->post_type ?? false;
}

function get_the_title( $post = null ): string {
	$id = is_object( $post ) ? (int) $post->ID : (int) $post;
	$p  = $GLOBALS['elphmcp_test']['posts'][ $id ] ?? null;
	return $p->post_title ?? '';
}

function get_the_date( $format = '', $post = null ) {
	return '2026-01-01T00:00:00+00:00';
}

function get_the_modified_date( $format = '', $post = null ) {
	return '2026-01-02T00:00:00+00:00';
}

function get_the_author_meta( $field, $user_id = false ) {
	return 'Test Author';
}

function get_bloginfo( $show = '' ) {
	return 'name' === $show ? 'Test Site' : '';
}

function home_url( $path = '/' ) {
	return 'http://example.test' . $path;
}

function wp_get_attachment_url( $attachment_id ) {
	return $GLOBALS['elphmcp_test']['attachments'][ (int) $attachment_id ] ?? false;
}

function has_post_thumbnail( $post_id ): bool {
	return ! empty( $GLOBALS['elphmcp_test']['thumbnails'][ (int) $post_id ] );
}

function set_post_thumbnail( $post_id, $attachment_id ): bool {
	$GLOBALS['elphmcp_test']['thumbnails'][ (int) $post_id ] = (int) $attachment_id;
	return true;
}

function wp_strip_all_tags( $text ) {
	return trim( (string) preg_replace( '/<[^>]*>/', ' ', (string) $text ) );
}

function get_term( $term_id, $taxonomy = '' ) {
	return $GLOBALS['elphmcp_test']['terms'][ (int) $term_id ] ?? null;
}

function get_term_meta( $term_id, $key = '', $single = false ) {
	$all = $GLOBALS['elphmcp_test']['term_meta'][ (int) $term_id ] ?? array();
	if ( '' === $key ) {
		return $all;
	}
	$value = $all[ $key ] ?? '';
	return $single ? $value : array( $value );
}

function update_term_meta( $term_id, $key, $value ) {
	$GLOBALS['elphmcp_test']['term_meta'][ (int) $term_id ][ $key ] = $value;
	return true;
}

/**
 * Minimal $wpdb stand-in for the AIOSEO adapter (the only integration that
 * uses a custom table instead of post/term meta). `get_row()` only
 * understands the "WHERE post_id = %d" / "WHERE term_id = %d" shapes this
 * adapter actually issues — it is not a general SQL engine.
 */
if ( ! class_exists( 'wpdb' ) ) {
	class wpdb {
		public $prefix = 'wp_';

		public function prepare( $query, ...$args ) {
			foreach ( $args as $arg ) {
				$query = preg_replace( '/%[ds]/', is_string( $arg ) ? "'" . addslashes( $arg ) . "'" : (string) (int) $arg, $query, 1 );
			}
			return $query;
		}

		public function get_row( $query ) {
			if ( preg_match( '/aioseo_posts.*post_id\s*=\s*(\d+)/is', $query, $m ) ) {
				$row = $GLOBALS['elphmcp_test']['aioseo_posts'][ (int) $m[1] ] ?? null;
				return $row ? (object) $row : null;
			}
			if ( preg_match( '/aioseo_terms.*term_id\s*=\s*(\d+)/is', $query, $m ) ) {
				$row = $GLOBALS['elphmcp_test']['aioseo_terms'][ (int) $m[1] ] ?? null;
				return $row ? (object) $row : null;
			}
			return null;
		}

		public function insert( $table, $data ) {
			$this->store( $table, $data );
			return 1;
		}

		public function replace( $table, $data ) {
			$this->store( $table, $data );
			return 1;
		}

		public function update( $table, $data, $where ) {
			$this->store( $table, array_merge( $where, $data ) );
			return 1;
		}

		private function store( $table, $data ) {
			if ( false !== strpos( $table, 'aioseo_posts' ) && isset( $data['post_id'] ) ) {
				$id = (int) $data['post_id'];
				$GLOBALS['elphmcp_test']['aioseo_posts'][ $id ] = array_merge( $GLOBALS['elphmcp_test']['aioseo_posts'][ $id ] ?? array(), $data );
			} elseif ( false !== strpos( $table, 'aioseo_terms' ) && isset( $data['term_id'] ) ) {
				$id = (int) $data['term_id'];
				$GLOBALS['elphmcp_test']['aioseo_terms'][ $id ] = array_merge( $GLOBALS['elphmcp_test']['aioseo_terms'][ $id ] ?? array(), $data );
			}
		}
	}
}
$GLOBALS['wpdb'] = new wpdb();

// ---------------------------------------------------------------------------
// ACF stubs (fixture-driven)
// ---------------------------------------------------------------------------

function acf_get_field_groups( $args = array() ): array {
	if ( isset( $args['post_id'] ) ) {
		return $GLOBALS['elphmcp_test']['groups_for_post'][ (int) $args['post_id'] ] ?? array();
	}
	return $GLOBALS['elphmcp_test']['field_groups'];
}

function acf_get_field_group( $key ) {
	foreach ( $GLOBALS['elphmcp_test']['field_groups'] as $group ) {
		if ( ( $group['key'] ?? '' ) === $key || ( isset( $group['ID'] ) && $group['ID'] === $key ) ) {
			return $group;
		}
	}
	return false;
}

function acf_get_fields( $group ): array {
	$key = is_array( $group ) ? ( $group['key'] ?? '' ) : (string) $group;
	return $GLOBALS['elphmcp_test']['group_fields'][ $key ] ?? array();
}

function acf_get_field( $key ) {
	return $GLOBALS['elphmcp_test']['fields_by_key'][ $key ] ?? false;
}

function acf_get_field_type( $type ) {
	return 'unknown_type' !== $type;
}

function acf_get_setting( $name ) {
	if ( 'pro' === $name ) {
		return $GLOBALS['elphmcp_test']['acf_pro'];
	}
	return null;
}

function acf_get_options_pages() {
	return $GLOBALS['elphmcp_test']['options_pages'];
}

function get_field( $key, $target = false, $format = true ) {
	return $GLOBALS['elphmcp_test']['values'][ (string) $target ][ $key ] ?? null;
}

function get_field_objects( $target = false, $format = true ) {
	return $GLOBALS['elphmcp_test']['field_objects'][ (string) $target ] ?? array();
}

function get_field_object( $name, $target = false, $format = true, $load_value = true ) {
	$objects = $GLOBALS['elphmcp_test']['field_objects'][ (string) $target ] ?? array();
	return $objects[ $name ] ?? false;
}

function update_field( $key, $value, $target = false ): bool {
	$GLOBALS['elphmcp_test']['update_field_calls'][]                    = array( $key, $value, $target );
	$GLOBALS['elphmcp_test']['values'][ (string) $target ][ $key ] = $value;
	return true;
}

function acf_import_field_group( $group ) {
	$group['ID']                                = 101 + count( $GLOBALS['elphmcp_test']['imported_groups'] );
	$GLOBALS['elphmcp_test']['imported_groups'][] = $group;
	return $group;
}

function acf_update_field_group( $group ) {
	$GLOBALS['elphmcp_test']['updated_groups'][] = $group;
	return $group;
}

function acf_update_field( $field ) {
	if ( empty( $field['key'] ) ) {
		$field['key'] = uniqid( 'field_' );
	}
	$GLOBALS['elphmcp_test']['updated_fields'][] = $field;
	return $field;
}

// ---------------------------------------------------------------------------
// WordPress post-type / taxonomy registry stubs
// ---------------------------------------------------------------------------

function post_type_exists( $slug ): bool {
	return in_array( (string) $slug, $GLOBALS['elphmcp_test']['existing_types'], true );
}

function taxonomy_exists( $slug ): bool {
	return in_array( (string) $slug, $GLOBALS['elphmcp_test']['existing_taxes'], true );
}

// ---------------------------------------------------------------------------
// ACF 6.1+ CPT / taxonomy stubs (present in the harness = "ACF 6.1+"; the
// ELPHMCP_ACF_Abilities::cpt_tax_supported() gate keys off function_exists).
// ---------------------------------------------------------------------------

function acf_get_acf_post_types(): array {
	return array_values( $GLOBALS['elphmcp_test']['acf_post_types'] );
}

function acf_get_acf_taxonomies(): array {
	return array_values( $GLOBALS['elphmcp_test']['acf_taxonomies'] );
}

function acf_get_internal_post_type( $id, $post_type ) {
	$store = 'acf-post-type' === $post_type ? 'acf_post_types' : 'acf_taxonomies';
	foreach ( $GLOBALS['elphmcp_test'][ $store ] as $item ) {
		if ( ( $item['key'] ?? '' ) === $id || ( isset( $item['ID'] ) && (int) $item['ID'] === (int) $id ) ) {
			return $item;
		}
	}
	return false;
}

function acf_import_post_type( $def ) {
	$def['ID']                                = 201 + count( $GLOBALS['elphmcp_test']['imported_types'] );
	$GLOBALS['elphmcp_test']['imported_types'][] = $def;
	$GLOBALS['elphmcp_test']['acf_post_types'][ $def['key'] ] = $def;
	return $def;
}

function acf_import_taxonomy( $def ) {
	$def['ID']                                = 301 + count( $GLOBALS['elphmcp_test']['imported_taxes'] );
	$GLOBALS['elphmcp_test']['imported_taxes'][] = $def;
	$GLOBALS['elphmcp_test']['acf_taxonomies'][ $def['key'] ] = $def;
	return $def;
}

function acf_update_internal_post_type( $item, $post_type ) {
	$GLOBALS['elphmcp_test']['updated_internal'][] = array( 'post_type' => $post_type, 'item' => $item );
	return $item;
}

// ---------------------------------------------------------------------------
// Plugin shim + class under test
// ---------------------------------------------------------------------------

function elphmcp_register_ability( string $name, array $args ) {
	$GLOBALS['elphmcp_test']['abilities'][ $name ] = $args;
	return true;
}

// ---------------------------------------------------------------------------
// Meta Box (rwmb_*) stubs, fixture-driven via $GLOBALS['elphmcp_test']['metabox']
// ---------------------------------------------------------------------------

if ( ! defined( 'RWMB_VER' ) ) { define( 'RWMB_VER', '5.13.1' ); }

if ( ! class_exists( 'ELPHMCP_Test_MB' ) ) {
	/** Minimal RW_Meta_Box test double. */
	class ELPHMCP_Test_MB {
		public $meta_box;
		private $object_type;
		public function __construct( array $meta_box, string $object_type = 'post' ) {
			$this->meta_box = $meta_box; $this->object_type = $object_type;
		}
		public function __get( $k ) { return $this->meta_box[ $k ] ?? null; }
		public function get_object_type() { return $this->object_type; }
	}
}
if ( ! class_exists( 'ELPHMCP_Test_MB_Registry' ) ) {
	class ELPHMCP_Test_MB_Registry {
		public function all() { return $GLOBALS['elphmcp_test']['metabox']['boxes'] ?? array(); }
		public function get_by( $filter ) {
			$ot = $filter['object_type'] ?? null;
			return array_filter( $this->all(), static function ( $mb ) use ( $ot ) {
				return null === $ot || $mb->get_object_type() === $ot;
			} );
		}
	}
}
if ( ! function_exists( 'rwmb_get_registry' ) ) {
	function rwmb_get_registry( $type ) { return new ELPHMCP_Test_MB_Registry(); }
}
if ( ! function_exists( 'rwmb_meta' ) ) {
	function rwmb_meta( $key, $args = array(), $object_id = null ) {
		$ot  = $args['object_type'] ?? 'post';
		return $GLOBALS['elphmcp_test']['metabox']['values'][ $ot ][ (string) $object_id ][ $key ] ?? '';
	}
}
if ( ! function_exists( 'rwmb_set_meta' ) ) {
	function rwmb_set_meta( $object_id, $key, $value, $args = array() ) {
		$ot = $args['object_type'] ?? 'post';
		// Emulate MB: no-op for unregistered fields.
		$known = false;
		foreach ( $GLOBALS['elphmcp_test']['metabox']['boxes'] ?? array() as $mb ) {
			foreach ( (array) $mb->fields as $f ) { if ( ( $f['id'] ?? '' ) === $key ) { $known = true; break 2; } }
		}
		if ( $known ) { $GLOBALS['elphmcp_test']['metabox']['values'][ $ot ][ (string) $object_id ][ $key ] = $value; }
	}
}

// ---------------------------------------------------------------------------
// Contact Form 7 stubs, fixture-driven via $GLOBALS['elphmcp_test']['cf7']['forms']
// ---------------------------------------------------------------------------

if ( ! defined( 'WPCF7_VERSION' ) ) { define( 'WPCF7_VERSION', '6.1.6' ); }

if ( ! class_exists( 'WPCF7_FormTag' ) ) {
	class WPCF7_FormTag {
		public $name = '';
		public $type = '';
		public $basetype = '';
		public $values = array();
		public $labels = array();
		public function __construct( array $d = array() ) {
			foreach ( $d as $k => $v ) {
				if ( property_exists( $this, $k ) ) {
					$this->{$k} = $v;
				}
			}
		}
		public function is_required(): bool {
			return str_ends_with( (string) $this->type, '*' );
		}
	}
}

if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
	class WPCF7_ContactForm {
		private $id_;
		public function __construct( $id ) {
			$this->id_ = (int) $id;
		}
		public static function find( $args = array() ) {
			$out = array();
			foreach ( array_keys( $GLOBALS['elphmcp_test']['cf7']['forms'] ?? array() ) as $id ) {
				$out[] = new self( $id );
			}
			return $out;
		}
		public static function get_instance( $id ) {
			$id = (int) ( is_object( $id ) ? ( $id->ID ?? 0 ) : $id );
			return isset( $GLOBALS['elphmcp_test']['cf7']['forms'][ $id ] ) ? new self( $id ) : null;
		}
		private function store(): array {
			return $GLOBALS['elphmcp_test']['cf7']['forms'][ $this->id_ ] ?? array();
		}
		public function id() {
			return $this->id_;
		}
		public function name() {
			return $this->store()['slug'] ?? '';
		}
		public function title() {
			return $this->store()['title'] ?? '';
		}
		public function prop( $k ) {
			return $this->store()['props'][ $k ] ?? '';
		}
		public function set_properties( $props ) {
			foreach ( (array) $props as $k => $v ) {
				$GLOBALS['elphmcp_test']['cf7']['forms'][ $this->id_ ]['props'][ $k ] = $v;
			}
		}
		public function save() {
			return true;
		}
		public function scan_form_tags() {
			$tags = array();
			foreach ( $this->store()['tags'] ?? array() as $t ) {
				$tags[] = new WPCF7_FormTag( $t );
			}
			return $tags;
		}
	}
}

if ( ! defined( 'ELPHMCP_URL' ) ) {
	define( 'ELPHMCP_URL', 'https://example.test/wp-content/plugins/elphmcp/' );
}
if ( ! function_exists( 'wp_verify_nonce' ) ) {
	// A nonce is valid when it equals "nonce:<action>".
	function wp_verify_nonce( $nonce, $action = -1 ) {
		return ( 'nonce:' . $action ) === $nonce ? 1 : false;
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}
if ( ! function_exists( 'sanitize_hex_color' ) ) {
	function sanitize_hex_color( $color ) {
		return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $color ) ? $color : null;
	}
}
if ( ! function_exists( 'current_time' ) ) {
	function current_time( $type, $gmt = 0 ) {
		return gmdate( 'Y-m-d H:i:s' );
	}
}

require_once ELPHMCP_DIR . 'includes/abilities/forms/class-form-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-cf7-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-wpforms-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-gravityforms-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-fluentforms-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-ninjaforms-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-formidable-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-metform-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-sureforms-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/forms/class-forminator-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-acf-abilities.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-metabox-abilities.php';
require_once ELPHMCP_DIR . 'includes/class-elementor-data.php';
require_once ELPHMCP_DIR . 'includes/class-element-label.php';
require_once ELPHMCP_DIR . 'includes/class-content-extractor.php';
require_once ELPHMCP_DIR . 'includes/class-color-contrast.php';
require_once ELPHMCP_DIR . 'includes/class-seo-meta.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-seo-abilities.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-a11y-abilities.php';
require_once ELPHMCP_DIR . 'includes/class-page-snapshot-pro.php';
require_once ELPHMCP_DIR . 'includes/abilities/seo/class-seo-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/seo/class-slimseo-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/seo/class-yoast-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/seo/class-rankmath-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/seo/class-seopress-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/seo/class-seoframework-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/seo/class-aioseo-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/seo/class-surerank-integration.php';
require_once ELPHMCP_DIR . 'includes/class-sandbox-template-compiler.php';
require_once ELPHMCP_DIR . 'includes/class-widget-generator.php';
require_once ELPHMCP_DIR . 'includes/sandbox/interface-sandbox-artifact.php';
require_once ELPHMCP_DIR . 'includes/sandbox/class-sandbox-paths.php';
require_once ELPHMCP_DIR . 'includes/sandbox/class-sandbox-bundle.php';
require_once ELPHMCP_DIR . 'includes/sandbox/class-sandbox-store.php';
require_once ELPHMCP_DIR . 'includes/class-block-generator.php';
require_once ELPHMCP_DIR . 'includes/class-block-store.php';
require_once ELPHMCP_DIR . 'includes/class-block-loader.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-widget-builder-abilities.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-block-builder-abilities.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-system-kit-abilities.php';
require_once ELPHMCP_DIR . 'includes/abilities/addons/class-addon-pack-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/addons/class-essential-addons-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/addons/class-premium-addons-integration.php';
require_once ELPHMCP_DIR . 'includes/abilities/addons/class-uae-integration.php';
require_once ELPHMCP_DIR . 'includes/memory/class-memory-store.php';
require_once ELPHMCP_DIR . 'includes/memory/class-memory-digest.php';
require_once ELPHMCP_DIR . 'includes/memory/class-memory-injector.php';
require_once ELPHMCP_DIR . 'includes/memory/class-memory-summarizer.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-memory-abilities.php';
require_once ELPHMCP_DIR . 'includes/modules/class-module.php';
require_once ELPHMCP_DIR . 'includes/modules/class-memory-module.php';
require_once ELPHMCP_DIR . 'includes/themer/class-themer-matcher-registry.php';
require_once ELPHMCP_DIR . 'includes/themer/class-themer-context.php';
require_once ELPHMCP_DIR . 'includes/themer/class-themer-conditions.php';
require_once ELPHMCP_DIR . 'includes/themer/class-themer-pro-matchers.php';
require_once ELPHMCP_DIR . 'includes/themer/class-themer-pro-conditions.php';
require_once ELPHMCP_DIR . 'includes/themer/class-themer-pro.php';
require_once ELPHMCP_DIR . 'includes/class-skill-catalog.php';
require_once ELPHMCP_DIR . 'includes/abilities/class-skill-abilities.php';
require_once ELPHMCP_DIR . 'includes/admin/class-pro-skills.php';
require_once ELPHMCP_DIR . 'includes/modules/class-agent-skills-module.php';
require_once ELPHMCP_DIR . 'includes/class-system-kit-writer.php';
require_once ELPHMCP_DIR . 'includes/class-kit-backup-store.php';
require_once ELPHMCP_DIR . 'includes/class-free-brand-kits.php';
require_once ELPHMCP_DIR . 'includes/admin/class-brand-kits-ajax.php';

if ( ! function_exists( 'wp_salt' ) ) {
	function wp_salt( $scheme = 'auth' ): string {
		return 'test-salt-' . $scheme;
	}
}
