/**
 * WhatsApp Button — editor.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var PREFIX = 'wp-block-mizan-tools-whatsapp-button__';

	function digits( phone ) {
		return String( phone || '' ).replace( /\D+/g, '' ).replace( /^00/, '' );
	}

	function icon( d, className ) {
		return el(
			'svg',
			{ className: 'mizan-tools-icon' + ( className ? ' ' + className : '' ), viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false },
			el( 'path', { d: d } )
		);
	}

	blocks.registerBlockType( 'mizan-tools/whatsapp-button', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var number = digits( attributes.phone );
			var local = number.length >= 8 && '0' === number.charAt( 0 );
			var valid = number.length >= 8 && ! local;

			function set( key ) {
				return function ( value ) {
					var update = {};
					update[ key ] = value;
					props.setAttributes( update );
				};
			}

			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'WhatsApp', 'mizan-tools' ) },
						el( components.TextControl, {
							label: __( 'WhatsApp number', 'mizan-tools' ),
							help: __( 'The full number with the country code, e.g. +966 50 000 0000.', 'mizan-tools' ),
							type: 'tel',
							value: attributes.phone,
							onChange: set( 'phone' ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( components.TextareaControl, {
							label: __( 'Prefilled message (optional)', 'mizan-tools' ),
							help: __( 'Shoppers can edit it before sending.', 'mizan-tools' ),
							value: attributes.message,
							onChange: set( 'message' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( components.ToggleControl, {
							label: __( 'Show the number on the button', 'mizan-tools' ),
							checked: !! attributes.showNumber,
							onChange: set( 'showNumber' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( components.ToggleControl, {
							label: __( 'Open in a new tab', 'mizan-tools' ),
							help: __( 'Screen reader users hear that the link opens a new tab, and an icon shows it.', 'mizan-tools' ),
							checked: !! attributes.openInNewTab,
							onChange: set( 'openInNewTab' ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				! valid &&
					el(
						components.Notice,
						{ status: 'warning', isDismissible: false },
						local
							? __( 'Write the number in international form, starting with the country code (such as +966), not with 0. Until then the button does not show on the storefront.', 'mizan-tools' )
							: __( 'Add your WhatsApp number in the block settings. Until then the button does not show on the storefront.', 'mizan-tools' )
					),
				el(
					'span',
					{ className: PREFIX + 'link wp-element-button' },
					icon( 'M20 12a8 8 0 0 1-11.6 7.1L4 20l1-4A8 8 0 1 1 20 12Z' ),
					el(
						'span',
						{ className: PREFIX + 'label' },
						el( blockEditor.RichText, {
							tagName: 'span',
							value: attributes.label,
							allowedFormats: [],
							withoutInteractiveFormatting: true,
							placeholder: __( 'Chat on WhatsApp', 'mizan-tools' ),
							'aria-label': __( 'Button text', 'mizan-tools' ),
							onChange: function ( value ) {
								props.setAttributes( { label: value.replace( /<[^>]*>/g, '' ) } );
							},
						} ),
						attributes.openInNewTab && icon( 'M14 4h6v6M20 4l-9 9M18 14v6H4V6h6', PREFIX + 'external' )
					),
					attributes.showNumber && attributes.phone && el( 'bdi', { className: PREFIX + 'number', dir: 'ltr' }, attributes.phone )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
