/**
 * Shared block-editor script for every ELPHMCP-generated ("Custom (ELPHMCP)")
 * block. Plugin-shipped, hand-written, security-reviewed — never generated
 * from an AI spec. Renders generic Inspector controls from each block's own
 * `elphmcpControls` metadata (localized by ELPHMCP_Block_Loader as
 * `window.elphmcpBlocksData`) and previews the block via core's
 * ServerSideRender, which calls back into the block's own render.php on the
 * server. No JSX/build step: plain wp.element.createElement calls.
 *
 * @package ELPHMCP
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element || ! wp.blockEditor ) {
		return;
	}

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var components = wp.components;
	var ServerSideRender = wp.serverSideRender || wp.components.ServerSideRender;
	var __ = ( wp.i18n && wp.i18n.__ ) || function ( s ) { return s; };

	var blocksData = window.elphmcpBlocksData || {};

	/**
	 * One Inspector field for a single control, generic across every
	 * generated block — the control TYPE (declared in the spec, not
	 * arbitrary AI-authored code) picks the component.
	 */
	function fieldFor( control, value, setValue ) {
		var label = control.label || control.name;

		switch ( control.type ) {
			case 'textarea':
			case 'wysiwyg':
				return el( components.TextareaControl, {
					key: control.name,
					label: label,
					value: value || '',
					onChange: setValue,
				} );
			case 'url':
				return el( components.TextControl, {
					key: control.name,
					label: label,
					type: 'url',
					value: value || '',
					onChange: setValue,
				} );
			case 'color':
				return el(
					'div',
					{ key: control.name, className: 'elphmcp-block-color-field' },
					el( 'label', {}, label ),
					el( components.ColorPicker, {
						color: value || '#000000',
						onChange: setValue,
						enableAlpha: false,
					} )
				);
			case 'number':
				return el( components.TextControl, {
					key: control.name,
					label: label,
					type: 'number',
					value: value || 0,
					onChange: function ( v ) { setValue( Number( v ) ); },
				} );
			case 'select':
				var opts = [];
				if ( control.options ) {
					for ( var k in control.options ) {
						if ( Object.prototype.hasOwnProperty.call( control.options, k ) ) {
							opts.push( { value: k, label: control.options[ k ] } );
						}
					}
				}
				return el( components.SelectControl, {
					key: control.name,
					label: label,
					value: value || '',
					options: opts,
					onChange: setValue,
				} );
			case 'switch':
				return el( components.ToggleControl, {
					key: control.name,
					label: label,
					checked: !! value,
					onChange: setValue,
				} );
			case 'image':
				var img = value || {};
				return el(
					'div',
					{ key: control.name, className: 'elphmcp-block-image-field' },
					el( 'label', {}, label ),
					el( MediaUpload, {
						onSelect: function ( media ) {
							setValue( { id: media.id, url: media.url, alt: media.alt || '' } );
						},
						allowedTypes: [ 'image' ],
						render: function ( props ) {
							return el(
								components.Button,
								{ onClick: props.open, variant: 'secondary' },
								img.url ? __( 'Replace image' ) : __( 'Select image' )
							);
						},
					} ),
					img.url ? el( 'img', { src: img.url, alt: img.alt || '', style: { maxWidth: '100%', marginTop: '8px' } } ) : null
				);
			case 'text':
			default:
				return el( components.TextControl, {
					key: control.name,
					label: label,
					value: value || '',
					onChange: setValue,
				} );
		}
	}

	Object.keys( blocksData ).forEach( function ( blockName ) {
		var meta = blocksData[ blockName ] || {};
		var controls = meta.controls || [];

		registerBlockType( blockName, {
			edit: function ( props ) {
				var attributes = props.attributes;
				var setAttributes = props.setAttributes;
				var blockProps = useBlockProps ? useBlockProps() : {};

				var fields = controls.map( function ( control ) {
					return fieldFor( control, attributes[ control.name ], function ( v ) {
						var patch = {};
						patch[ control.name ] = v;
						setAttributes( patch );
					} );
				} );

				return el(
					wp.element.Fragment,
					{},
					el(
						InspectorControls,
						{},
						el(
							components.PanelBody,
							{ title: __( 'Block settings' ) },
							fields
						)
					),
					el(
						'div',
						blockProps,
						ServerSideRender
							? el( ServerSideRender, { block: blockName, attributes: attributes } )
							: el( 'p', {}, __( 'Preview unavailable — server-side render component not loaded.' ) )
					)
				);
			},
			save: function () {
				// Dynamic block: render.php renders on both editor preview
				// (via ServerSideRender) and the front end. Nothing to save.
				return null;
			},
		} );
	} );
} )( window.wp );
