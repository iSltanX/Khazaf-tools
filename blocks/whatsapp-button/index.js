/**
 * WhatsApp Button — editor.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var interpolate = element.createInterpolateElement;
	var __ = i18n.__;
	var PREFIX = 'wp-block-khazaf-tools-whatsapp-button__';

	var MESSAGE_LENGTH = 500;

	// Calling codes whose numbers keep their leading zero in international
	// form: Italy, San Marino and the Vatican.
	var ZERO_KEPT = [ '39', '378', '379' ];

	// The country code the examples start with: the store's own, or Saudi Arabia's.
	var countryCode = '+' + ( ( window.khazafToolsEditor && window.khazafToolsEditor.callingCode ) || '966' );

	/**
	 * A phone number reads left to right inside an Arabic sentence, so it goes
	 * into the sentence as an element of its own, not as part of its text.
	 */
	function ltr( text ) {
		return el( 'bdi', { dir: 'ltr' }, text );
	}

	// The shortest and longest national numbers read as numbers of the store's
	// country when they are typed without their zero and without a country code.
	var NATIONAL_LENGTH = [ 7, 10 ];

	/**
	 * Reads a phone number as wa.me needs it, and says whether the store's
	 * calling code was put in front. Mirrors khazaf_tools_whatsapp_reading()
	 * in includes/whatsapp.php: keep the two the same, so the editor shows
	 * exactly the number the storefront opens.
	 */
	function reading( phone ) {
		var code = ( window.khazafToolsEditor && window.khazafToolsEditor.callingCode ) || '';
		var typed = String( phone || '' )
			.replace( /[\u0660-\u0669]/g, function ( digit ) {
				return String( digit.charCodeAt( 0 ) - 0x0660 );
			} )
			.replace( /[\u06F0-\u06F9]/g, function ( digit ) {
				return String( digit.charCodeAt( 0 ) - 0x06f0 );
			} )
			.replace( /[^0-9+]+/g, '' );
		var marked = /^(\+|00)/.test( typed );
		var number = typed.replace( /\D+/g, '' ).replace( /^00/, '' );
		var added = false;

		if ( code && number ) {
			var keepsZero = -1 !== ZERO_KEPT.indexOf( code );

			if ( '0' === number.charAt( 0 ) ) {
				number = code + ( keepsZero ? number : number.replace( /^0+/, '' ) );
			} else if ( marked || 0 === number.indexOf( code ) ) {
				if ( ! keepsZero && 0 === number.indexOf( code + '0' ) ) {
					number = code + number.slice( code.length ).replace( /^0+/, '' );
				}
			} else if ( number.length >= NATIONAL_LENGTH[ 0 ] && number.length <= NATIONAL_LENGTH[ 1 ] ) {
				number = code + number;
				added = true;
			}
		}

		return { number: number, added: added };
	}

	function icon( d, className ) {
		return el(
			'svg',
			{ className: 'khazaf-tools-icon' + ( className ? ' ' + className : '' ), viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false },
			el( 'path', { d: d } )
		);
	}

	blocks.registerBlockType( 'khazaf-tools/whatsapp-button', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var read = reading( attributes.phone );
			var number = read.number;
			var local = number.length >= 8 && '0' === number.charAt( 0 );
			var tooLong = number.length > 15;
			var valid = number.length >= 8 && ! local && ! tooLong;
			var warning = __( 'Add your WhatsApp number in the block settings. Until then the button does not show on the storefront.', 'khazaf-tools' );

			if ( tooLong ) {
				warning = __( 'A phone number has at most 15 digits, country code included. Until it is corrected the button does not show on the storefront.', 'khazaf-tools' );
			} else if ( local ) {
				warning = interpolate(
					/* translators: <code /> is replaced by the store's country code, such as +966. */
					__( 'Write the number in international form, starting with the country code (such as <code />), not with 0. Until then the button does not show on the storefront.', 'khazaf-tools' ),
					{ code: ltr( countryCode ) }
				);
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
						{ title: __( 'WhatsApp', 'khazaf-tools' ) },
						el( components.TextControl, {
							label: __( 'WhatsApp number', 'khazaf-tools' ),
							help: valid
								? i18n.sprintf(
										read.added
											? /* translators: %s: the WhatsApp link the button opens, such as wa.me/966500000000. */
											  __( 'The number has no country code, so it is read as a number in your store’s country: the button opens %s. For a number in another country, start it with + and that country’s code.', 'khazaf-tools' )
											: /* translators: %s: the WhatsApp link the button opens, such as wa.me/966500000000. */
											  __( 'The button opens %s.', 'khazaf-tools' ),
										'wa.me/' + number
								  )
								: interpolate(
										/* translators: <number /> is replaced by an example phone number that starts with the store's country code. */
										__( 'The full number with the country code, such as <number />.', 'khazaf-tools' ),
										{ number: ltr( countryCode + ' 50 000 0000' ) }
								  ),
							type: 'tel',
							value: attributes.phone,
							onChange: set( 'phone' ),
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( components.TextareaControl, {
							label: __( 'Prefilled message (optional)', 'khazaf-tools' ),
							help: __( 'Shoppers can edit it before sending. Up to 500 characters, and line breaks are kept.', 'khazaf-tools' ),
							maxLength: MESSAGE_LENGTH,
							value: attributes.message,
							onChange: set( 'message' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( components.ToggleControl, {
							label: __( 'Show the number on the button', 'khazaf-tools' ),
							checked: !! attributes.showNumber,
							onChange: set( 'showNumber' ),
							__nextHasNoMarginBottom: true,
						} ),
						el( components.ToggleControl, {
							label: __( 'Open in a new tab', 'khazaf-tools' ),
							help: __( 'Screen reader users hear that the link opens a new tab, and an icon shows it.', 'khazaf-tools' ),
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
							placeholder: __( 'Chat on WhatsApp', 'khazaf-tools' ),
							'aria-label': __( 'Button text', 'khazaf-tools' ),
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
