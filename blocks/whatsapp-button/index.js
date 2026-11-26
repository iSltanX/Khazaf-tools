/**
 * WhatsApp Button — editor.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var PREFIX = 'wp-block-mizan-tools-whatsapp-button__';

	var MESSAGE_LENGTH = 500;

	/**
	 * Reads a phone number as wa.me needs it. Mirrors
	 * mizan_tools_whatsapp_number() in includes/whatsapp.php: keep the two
	 * the same, so the editor warns exactly when the storefront shows nothing.
	 */
	function digits( phone ) {
		var code = ( window.mizanToolsEditor && window.mizanToolsEditor.callingCode ) || '';
		var number = String( phone || '' )
			.replace( /[\u0660-\u0669]/g, function ( digit ) {
				return String( digit.charCodeAt( 0 ) - 0x0660 );
			} )
			.replace( /[\u06F0-\u06F9]/g, function ( digit ) {
				return String( digit.charCodeAt( 0 ) - 0x06f0 );
			} )
			.replace( /\D+/g, '' )
			.replace( /^00/, '' );

		if ( code && number ) {
			if ( '0' === number.charAt( 0 ) ) {
				number = code + number.replace( /^0+/, '' );
			} else if ( 0 === number.indexOf( code + '0' ) ) {
				number = code + number.slice( code.length ).replace( /^0+/, '' );
			}
		}

		return number;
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
			var tooLong = number.length > 15;
			var valid = number.length >= 8 && ! local && ! tooLong;
			var warning = __( 'Add your WhatsApp number in the block settings. Until then the button does not show on the storefront.', 'mizan-tools' );

			if ( tooLong ) {
				warning = __( 'A phone number has at most 15 digits, country code included. Until it is corrected the button does not show on the storefront.', 'mizan-tools' );
			} else if ( local ) {
				warning = __( 'Write the number in international form, starting with the country code (such as +966), not with 0. Until then the button does not show on the storefront.', 'mizan-tools' );
			}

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
							help: valid
								? i18n.sprintf(
										/* translators: %s: the WhatsApp link the button opens, such as wa.me/966500000000. */
										__( 'The button opens %s.', 'mizan-tools' ),
										'wa.me/' + number
								  )
								: __( 'The full number with the country code, e.g. +966 50 000 0000.', 'mizan-tools' ),
							type: 'tel',
							value: attributes.phone,
							onChange: set( 'phone' ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( components.TextareaControl, {
							label: __( 'Prefilled message (optional)', 'mizan-tools' ),
							help: __( 'Shoppers can edit it before sending. Up to 500 characters.', 'mizan-tools' ),
							maxLength: MESSAGE_LENGTH,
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
						warning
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
