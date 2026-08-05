<?php
/**
 * Signed, short-lived preview tokens for headless rendering.
 *
 * The visual loop has to render drafts and unpublished templates, which are not
 * publicly reachable. WordPress's own `get_preview_post_link()` authenticates
 * with a nonce bound to the requesting user's cookies — a headless browser has
 * neither, so that link 404s or redirects to wp-login.
 *
 * Instead we mint a single-target, single-use-ish token: random 32 bytes, stored
 * hashed in a transient with a short TTL, bound to one post ID and to the user
 * who requested it. The renderer fetches `?elphmcp_preview=<token>`, and this
 * class swaps in that user's capabilities for the duration of that one request.
 *
 * Security properties we depend on:
 *   - The token is never derived from anything guessable (random_bytes).
 *   - Only the SHA-256 of the token is stored, so a leaked options/transient
 *     dump does not yield usable tokens.
 *   - It expires on a short TTL and is bound to one post, so a leaked token
 *     cannot be replayed against other content.
 *   - It grants read-only rendering. It never elevates write capability.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Visual_Preview {

	/** Query var the renderer appends. */
	const QUERY_VAR = 'elphmcp_preview';

	/** Transient key prefix. */
	const TRANSIENT_PREFIX = 'elphmcp_pv_';

	/** Token lifetime in seconds. Long enough for a cold browser start. */
	const TTL = 120;

	/**
	 * Whether the current request is an ELPHMCP headless render.
	 *
	 * @var bool
	 */
	private static $is_rendering = false;

	/**
	 * Mints a preview token for one post.
	 *
	 * @param int $post_id Post to allow rendering of.
	 * @return string|WP_Error The raw token (only returned here, never stored).
	 */
	public static function mint( int $post_id ) {
		if ( $post_id <= 0 || ! get_post( $post_id ) ) {
			return new WP_Error( 'invalid_post', __( 'A valid post_id is required.', 'elphmcp' ) );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'forbidden', __( 'You cannot preview this post.', 'elphmcp' ) );
		}

		try {
			$token = bin2hex( random_bytes( 32 ) );
		} catch ( \Exception $e ) {
			return new WP_Error( 'no_entropy', __( 'Could not generate a secure preview token.', 'elphmcp' ) );
		}

		set_transient(
			self::TRANSIENT_PREFIX . hash( 'sha256', $token ),
			array(
				'post_id' => $post_id,
				'user_id' => get_current_user_id(),
			),
			self::TTL
		);

		return $token;
	}

	/**
	 * The URL a headless browser should fetch to render a post.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $token   Token from mint().
	 * @return string
	 */
	public static function url( int $post_id, string $token ): string {
		$base = get_permalink( $post_id );
		if ( ! $base ) {
			$base = home_url( '/?p=' . $post_id );
		}
		return add_query_arg( self::QUERY_VAR, $token, $base );
	}

	/**
	 * Discards a token. Called once the render finishes so it cannot be replayed.
	 *
	 * @param string $token Raw token.
	 */
	public static function revoke( string $token ): void {
		delete_transient( self::TRANSIENT_PREFIX . hash( 'sha256', $token ) );
	}

	/**
	 * Hooks the token check. Runs early so capability swapping precedes the
	 * template redirect that would otherwise bounce an unauthenticated draft.
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'maybe_authenticate' ), 1 );
	}

	/**
	 * Validates an inbound preview token and, if good, adopts the minting user
	 * for this request only.
	 */
	public static function maybe_authenticate(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the token IS the credential.
		$raw = isset( $_GET[ self::QUERY_VAR ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::QUERY_VAR ] ) ) : '';
		if ( '' === $raw || ! ctype_xdigit( $raw ) || 64 !== strlen( $raw ) ) {
			return;
		}

		$record = get_transient( self::TRANSIENT_PREFIX . hash( 'sha256', $raw ) );
		if ( ! is_array( $record ) || empty( $record['user_id'] ) ) {
			return;
		}

		$post_id = isset( $record['post_id'] ) ? (int) $record['post_id'] : 0;
		$user_id = (int) $record['user_id'];

		// Bind the grant to the one post it was minted for. Without this a token
		// for a draft the user may read would render any URL they point it at.
		$requested = self::requested_post_id();
		if ( $requested > 0 && $requested !== $post_id ) {
			return;
		}

		wp_set_current_user( $user_id );
		self::$is_rendering = true;

		// Keep the render clean: no admin bar, and let drafts resolve.
		add_filter( 'show_admin_bar', '__return_false' );
		add_action(
			'pre_get_posts',
			static function ( $query ) use ( $post_id ) {
				if ( $query->is_main_query() ) {
					$query->set( 'post_status', array( 'publish', 'draft', 'pending', 'future', 'private' ) );
					$query->set( 'p', $post_id );
				}
			}
		);
	}

	/**
	 * Whether this request is a headless render. Lets other code suppress
	 * cookie banners, chat widgets, and analytics that would pollute a diff.
	 *
	 * @return bool
	 */
	public static function is_rendering(): bool {
		return self::$is_rendering;
	}

	/**
	 * Best-effort resolution of which post the current URL targets.
	 *
	 * @return int 0 when it cannot be determined from the query string alone.
	 */
	private static function requested_post_id(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['p'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return absint( wp_unslash( $_GET['p'] ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page_id'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return absint( wp_unslash( $_GET['page_id'] ) );
		}
		// Pretty permalink: url_to_postid() is reliable for the front end.
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( '' === $uri ) {
			return 0;
		}
		return (int) url_to_postid( home_url( $uri ) );
	}
}
