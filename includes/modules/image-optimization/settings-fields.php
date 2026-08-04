<?php
/**
 * Knobs for the Image Optimization module card. Included by render_settings()
 * with $settings in scope. Rendered inside the Modules settings <form>.
 *
 * @package Aria
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$p = Aria_Image_Optimization_Module::PREFIX;

/**
 * Render one toggle-switch row.
 *
 * @param string $name  Option key.
 * @param bool   $on    Current state.
 * @param string $title Row title.
 * @param string $desc  Row description.
 * @param bool   $child Whether this is an indented sub-toggle.
 */
$aria_io_toggle = static function ( $name, $on, $title, $desc, $child = false ) {
	printf(
		'<label class="aria-switch aria-io-toggle%s">
			<input type="checkbox" name="%s" value="1"%s />
			<span class="elementor-mcp-toggle" aria-hidden="true"><span class="elementor-mcp-toggle-track"></span></span>
			<span class="aria-io-toggle-text">
				<span class="aria-io-toggle-title">%s</span>
				<span class="aria-io-toggle-desc">%s</span>
			</span>
		</label>',
		$child ? ' aria-io-toggle--child' : '',
		esc_attr( $name ),
		checked( $on, true, false ),
		esc_html( $title ),
		esc_html( $desc )
	);
};
?>
<div class="aria-io">

	<?php
	$aria_io_toggle(
		$p . 'compress',
		$settings['compress'],
		__( 'Compress images on upload', 'aria' ),
		__( 'Re-encode generated image sizes to shrink their file size.', 'aria' )
	);

	$aria_io_toggle(
		$p . 'webp',
		$settings['webp'],
		__( 'Generate WebP versions', 'aria' ),
		__( 'Create a .webp copy of each image size on upload.', 'aria' )
	);

	$aria_io_toggle(
		$p . 'webp_serve',
		$settings['webp_serve'],
		__( 'Serve WebP on the frontend', 'aria' ),
		__( 'Send WebP to browsers that support it. MCP & AI Chat always use WebP regardless of this.', 'aria' ),
		true
	);
	?>

	<hr class="aria-io-sep" />

	<div class="aria-io-field">
		<div class="aria-io-field-head">
			<label for="<?php echo esc_attr( $p . 'quality' ); ?>"><?php esc_html_e( 'Quality', 'aria' ); ?></label>
			<output class="aria-io-range-out" for="<?php echo esc_attr( $p . 'quality' ); ?>"><?php echo esc_html( (string) $settings['quality'] ); ?></output>
		</div>
		<input
			type="range"
			id="<?php echo esc_attr( $p . 'quality' ); ?>"
			name="<?php echo esc_attr( $p . 'quality' ); ?>"
			class="aria-io-range"
			min="1"
			max="100"
			step="1"
			value="<?php echo esc_attr( (string) $settings['quality'] ); ?>"
		/>
		<div class="aria-io-range-scale"><span><?php esc_html_e( 'Smaller files', 'aria' ); ?></span><span><?php esc_html_e( 'Higher quality', 'aria' ); ?></span></div>
	</div>

	<div class="aria-io-field">
		<div class="aria-io-field-head">
			<label for="<?php echo esc_attr( $p . 'max_dimension' ); ?>"><?php esc_html_e( 'Max dimension cap', 'aria' ); ?></label>
		</div>
		<div class="aria-io-inline">
			<input
				type="number"
				id="<?php echo esc_attr( $p . 'max_dimension' ); ?>"
				name="<?php echo esc_attr( $p . 'max_dimension' ); ?>"
				class="aria-io-number"
				min="0"
				step="1"
				value="<?php echo esc_attr( (string) $settings['max_dimension'] ); ?>"
			/>
			<span class="aria-io-unit"><?php esc_html_e( 'px', 'aria' ); ?></span>
		</div>
		<span class="aria-io-hint"><?php esc_html_e( 'Downscale large uploads to this width/height. 0 = off.', 'aria' ); ?></span>
	</div>

	<hr class="aria-io-sep" />

	<?php
	$aria_io_toggle(
		$p . 'keep_originals',
		$settings['keep_originals'],
		__( 'Keep backups of originals', 'aria' ),
		__( 'Store an untouched copy of every file so optimization stays reversible.', 'aria' )
	);
	?>
</div>
