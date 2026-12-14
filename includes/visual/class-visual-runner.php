<?php
/**
 * Bridge from PHP to the Node/Playwright sidecar.
 *
 * The sidecar is OPTIONAL. Many WordPress hosts disable proc_open/exec, and
 * none of them ship Chromium. Every entry point here reports unavailability as
 * a normal, actionable result rather than throwing, so a site without the
 * sidecar keeps all of its other tools.
 *
 * The job is written to the child's stdin as JSON, never to argv, so no tool
 * input is ever interpolated into a command line.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ELPHMCP_Visual_Runner {

	/** Option holding an explicit node binary path, for hosts where it is not on PATH. */
	const NODE_PATH_OPTION = 'elphmcp_visual_node_path';

	/** Hard ceiling on a render, independent of the per-job timeout. */
	const HARD_TIMEOUT = 180;

	/**
	 * Absolute path to the sidecar entry point.
	 *
	 * @return string
	 */
	public static function script_path(): string {
		return ELPHMCP_DIR . 'bin/visual/shot.mjs';
	}

	/**
	 * Why the sidecar cannot run, or '' when it can.
	 *
	 * @return string Empty string when available.
	 */
	public static function unavailable_reason(): string {
		if ( ! function_exists( 'proc_open' ) ) {
			return __( 'PHP proc_open() is disabled on this server, so the render sidecar cannot be started.', 'elphmcp' );
		}
		if ( ! is_readable( self::script_path() ) ) {
			return __( 'The render sidecar is missing from bin/visual/.', 'elphmcp' );
		}
		if ( ! is_dir( ELPHMCP_DIR . 'bin/visual/node_modules' ) ) {
			return __( 'Playwright is not installed. Run: npm install --prefix bin/visual', 'elphmcp' );
		}
		if ( '' === self::node_binary() ) {
			return __( 'No Node.js binary was found. Set the path in the ELPHMCP Tools tab if Node is installed elsewhere.', 'elphmcp' );
		}
		return '';
	}

	/**
	 * Whether rendering is currently possible.
	 *
	 * @return bool
	 */
	public static function is_available(): bool {
		return '' === self::unavailable_reason();
	}

	/**
	 * Resolves the node binary.
	 *
	 * @return string Empty string when not found.
	 */
	public static function node_binary(): string {
		$configured = (string) get_option( self::NODE_PATH_OPTION, '' );
		if ( '' !== $configured && is_executable( $configured ) ) {
			return $configured;
		}
		foreach ( array( '/usr/local/bin/node', '/usr/bin/node', '/opt/homebrew/bin/node', '/opt/node/bin/node' ) as $candidate ) {
			if ( is_executable( $candidate ) ) {
				return $candidate;
			}
		}
		// Last resort: ask the shell. Guarded because exec() is often disabled.
		if ( function_exists( 'exec' ) ) {
			$out = array();
			$rc  = 0;
			@exec( 'command -v node 2>/dev/null', $out, $rc ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.PHP.DiscouragedPHPFunctions.system_calls_exec
			if ( 0 === $rc && ! empty( $out[0] ) && is_executable( trim( $out[0] ) ) ) {
				return trim( $out[0] );
			}
		}
		return '';
	}

	/**
	 * Runs one render job.
	 *
	 * @param array $job Job array; see bin/visual/shot.mjs for the shape.
	 * @return array|WP_Error Decoded sidecar result.
	 */
	public static function run( array $job ) {
		$reason = self::unavailable_reason();
		if ( '' !== $reason ) {
			return new WP_Error( 'sidecar_unavailable', $reason );
		}

		$payload = wp_json_encode( $job );
		if ( false === $payload ) {
			return new WP_Error( 'bad_job', __( 'Could not encode the render job.', 'elphmcp' ) );
		}

		$descriptors = array(
			0 => array( 'pipe', 'r' ),
			1 => array( 'pipe', 'w' ),
			2 => array( 'pipe', 'w' ),
		);

		$cmd = escapeshellarg( self::node_binary() ) . ' ' . escapeshellarg( self::script_path() );

		$pipes   = array();
		$process = @proc_open( $cmd, $descriptors, $pipes, ELPHMCP_DIR . 'bin/visual' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_resource( $process ) ) {
			return new WP_Error( 'spawn_failed', __( 'Could not start the render sidecar.', 'elphmcp' ) );
		}

		fwrite( $pipes[0], $payload );
		fclose( $pipes[0] );

		stream_set_blocking( $pipes[1], false );
		stream_set_blocking( $pipes[2], false );

		$stdout   = '';
		$stderr   = '';
		$deadline = time() + self::HARD_TIMEOUT;

		while ( true ) {
			$status = proc_get_status( $process );
			$stdout .= (string) stream_get_contents( $pipes[1] );
			$stderr .= (string) stream_get_contents( $pipes[2] );

			if ( ! $status['running'] ) {
				break;
			}
			if ( time() > $deadline ) {
				proc_terminate( $process, 9 );
				fclose( $pipes[1] );
				fclose( $pipes[2] );
				proc_close( $process );
				return new WP_Error( 'render_timeout', __( 'The render sidecar exceeded its time limit.', 'elphmcp' ) );
			}
			usleep( 100000 );
		}

		// Drain whatever landed between the last read and exit.
		$stdout .= (string) stream_get_contents( $pipes[1] );
		$stderr .= (string) stream_get_contents( $pipes[2] );
		fclose( $pipes[1] );
		fclose( $pipes[2] );
		$exit = proc_close( $process );

		$decoded = json_decode( trim( $stdout ), true );
		if ( ! is_array( $decoded ) ) {
			return new WP_Error(
				'bad_sidecar_output',
				sprintf(
					/* translators: 1: exit code, 2: stderr excerpt */
					__( 'The render sidecar returned no usable result (exit %1$d): %2$s', 'elphmcp' ),
					$exit,
					substr( trim( $stderr ), 0, 300 )
				)
			);
		}

		if ( empty( $decoded['ok'] ) ) {
			return new WP_Error(
				'render_failed',
				isset( $decoded['error'] ) ? (string) $decoded['error'] : __( 'The render failed.', 'elphmcp' )
			);
		}

		return $decoded;
	}

	/**
	 * Directory holding a post's visual artifacts.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function artifact_dir( int $post_id ): string {
		return ELPHMCP_Sandbox_Paths::base_dir() . '/visual/' . $post_id;
	}

	/**
	 * Ensures the visual artifact directory exists and is not web-readable.
	 *
	 * @param int $post_id Post ID.
	 * @return true|WP_Error
	 */
	public static function ensure_artifact_dir( int $post_id ) {
		$dir = self::artifact_dir( $post_id );
		if ( ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'unwritable', __( 'Could not create the visual artifact directory.', 'elphmcp' ) );
		}
		ELPHMCP_Sandbox_Paths::harden();
		ELPHMCP_Sandbox_Paths::guard_subdir( ELPHMCP_Sandbox_Paths::base_dir() . '/visual' );
		return true;
	}
}
