<?php
/**
 * Knobs for the Image Optimization module card. Included by render_settings()
 * with $settings in scope. Rendered inside the Modules settings <form>.
 *
 * @package ELPHMCP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$p = ELPHMCP_Image_Optimization_Module::PREFIX;

/**
 * Render one toggle-switch row.
 *
 * @param string $name  Option key.
 * @param bool   $on    Current state.
 * @param string $title Row title.
 * @param string $desc  Row description.
 * @param bool   $child Whether this is an indented sub-toggle.
 */
$elphmcp_io_toggle = static function ( $name, $on, $title, $desc, $child = false ) {
	printf(
		'<label class="elphmcp-switch elphmcp-io-toggle%s">
			<input type="checkbox" name="%s" value="1"%s />
			<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
			<span class="elphmcp-io-toggle-text">
				<span class="elphmcp-io-toggle-title">%s</span>
				<span class="elphmcp-io-toggle-desc">%s</span>
			</span>
		</label>',
		$child ? ' elphmcp-io-toggle--child' : '',
		esc_attr( $name ),
		checked( $on, true, false ),
		esc_html( $title ),
		esc_html( $desc )
	);
};
?>
<div class="elphmcp-io">

	<?php
	$elphmcp_io_toggle(
		$p . 'compress',
		$settings['compress'],
		__( 'Compress images on upload', 'elphmcp' ),
		__( 'Re-encode generated image sizes to shrink their file size.', 'elphmcp' )
	);

	$elphmcp_io_toggle(
		$p . 'webp',
		$settings['webp'],
		__( 'Generate WebP versions', 'elphmcp' ),
		__( 'Create a .webp copy of each image size on upload.', 'elphmcp' )
	);

	$elphmcp_io_toggle(
		$p . 'webp_serve',
		$settings['webp_serve'],
		__( 'Serve WebP on the frontend', 'elphmcp' ),
		__( 'Send WebP to browsers that support it. MCP & AI Chat always use WebP regardless of this.', 'elphmcp' ),
		true
	);
	?>

	<hr class="elphmcp-io-sep" />

	<div class="elphmcp-io-field">
		<div class="elphmcp-io-field-head">
			<label for="<?php echo esc_attr( $p . 'quality' ); ?>"><?php esc_html_e( 'Quality', 'elphmcp' ); ?></label>
			<output class="elphmcp-io-range-out" for="<?php echo esc_attr( $p . 'quality' ); ?>"><?php echo esc_html( (string) $settings['quality'] ); ?></output>
		</div>
		<input
			type="range"
			id="<?php echo esc_attr( $p . 'quality' ); ?>"
			name="<?php echo esc_attr( $p . 'quality' ); ?>"
			class="elphmcp-io-range"
			min="1"
			max="100"
			step="1"
			value="<?php echo esc_attr( (string) $settings['quality'] ); ?>"
		/>
		<div class="elphmcp-io-range-scale"><span><?php esc_html_e( 'Smaller files', 'elphmcp' ); ?></span><span><?php esc_html_e( 'Higher quality', 'elphmcp' ); ?></span></div>
	</div>

	<div class="elphmcp-io-field">
		<div class="elphmcp-io-field-head">
			<label for="<?php echo esc_attr( $p . 'max_dimension' ); ?>"><?php esc_html_e( 'Max dimension cap', 'elphmcp' ); ?></label>
		</div>
		<div class="elphmcp-io-inline">
			<input
				type="number"
				id="<?php echo esc_attr( $p . 'max_dimension' ); ?>"
				name="<?php echo esc_attr( $p . 'max_dimension' ); ?>"
				class="elphmcp-io-number"
				min="0"
				step="1"
				value="<?php echo esc_attr( (string) $settings['max_dimension'] ); ?>"
			/>
			<span class="elphmcp-io-unit"><?php esc_html_e( 'px', 'elphmcp' ); ?></span>
		</div>
		<span class="elphmcp-io-hint"><?php esc_html_e( 'Downscale large uploads to this width/height. 0 = off.', 'elphmcp' ); ?></span>
	</div>

	<hr class="elphmcp-io-sep" />

	<?php
	$elphmcp_io_toggle(
		$p . 'keep_originals',
		$settings['keep_originals'],
		__( 'Keep backups of originals', 'elphmcp' ),
		__( 'Store an untouched copy of every file so optimization stays reversible.', 'elphmcp' )
	);
	?>
</div>
