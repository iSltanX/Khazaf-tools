/**
 * Business Trust Line — editor.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var PREFIX = 'wp-block-khazaf-tools-trust-line__';

	// The Saudi Ministry of Commerce's public inquiry about a commercial
	// registration. Shown as a hint in the editor only: the block links
	// nowhere until the store owner types an address.
	var SAUDI_INQUIRY = 'https://mc.gov.sa/ar/eservices/Pages/Commercial-data.aspx';

	blocks.registerBlockType( 'khazaf-tools/trust-line', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var crLabel = attributes.crLabel || __( 'Commercial registration', 'khazaf-tools' );
			var vatLabel = attributes.vatLabel || __( 'VAT number', 'khazaf-tools' );
			var verifyLabel = attributes.verifyLabel || __( 'Verify this business', 'khazaf-tools' );
			// As on the storefront: a verification link alone shows nothing.
			var empty = ! attributes.crNumber && ! attributes.vatNumber;

			function set( key ) {
				return function ( value ) {
					var update = {};
					update[ key ] = value;
					props.setAttributes( update );
				};
			}

			function text( key, label, help, type, placeholder ) {
				return el( components.TextControl, {
					label: label,
					help: help,
					type: type || 'text',
					placeholder: placeholder,
					value: attributes[ key ],
					onChange: set( key ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} );
			}

			var inspector = el(
				blockEditor.InspectorControls,
				{},
				el(
					components.PanelBody,
					{ title: __( 'Business details', 'khazaf-tools' ) },
					text( 'crNumber', __( 'Commercial registration number', 'khazaf-tools' ) ),
					text( 'crLabel', __( 'Label', 'khazaf-tools' ), __( 'Leave empty for “Commercial registration”.', 'khazaf-tools' ) ),
					text( 'vatNumber', __( 'VAT number', 'khazaf-tools' ) ),
					text( 'vatLabel', __( 'Label', 'khazaf-tools' ), __( 'Leave empty for “VAT number”.', 'khazaf-tools' ) )
				),
				el(
					components.PanelBody,
					{ title: __( 'Verification link', 'khazaf-tools' ) },
					text(
						'verifyUrl',
						__( 'Verification page URL (optional)', 'khazaf-tools' ),
						i18n.sprintf(
							/* translators: %s: the address of the Saudi Ministry of Commerce's inquiry page. */
							__( 'A public page where shoppers can check your registration. The link shows only when you add one. For a Saudi commercial registration, the Ministry of Commerce’s inquiry page is %s', 'khazaf-tools' ),
							SAUDI_INQUIRY
						),
						'url',
						SAUDI_INQUIRY
					),
					text( 'verifyLabel', __( 'Link text', 'khazaf-tools' ), __( 'Leave empty for “Verify this business”.', 'khazaf-tools' ) ),
					el( components.ToggleControl, {
						label: __( 'Open in a new tab', 'khazaf-tools' ),
						help: __( 'Screen reader users hear that the link opens a new tab.', 'khazaf-tools' ),
						checked: !! attributes.openInNewTab,
						onChange: set( 'openInNewTab' ),
						__nextHasNoMarginBottom: true,
					} )
				)
			);

			if ( empty ) {
				return el(
					'div',
					blockEditor.useBlockProps(),
					inspector,
					el(
						components.Placeholder,
						{ icon: 'shield', label: __( 'Business Trust Line', 'khazaf-tools' ) },
						__( 'Add your commercial registration and VAT numbers in the block settings.', 'khazaf-tools' )
					)
				);
			}

			return el(
				'p',
				blockEditor.useBlockProps(),
				inspector,
				attributes.crNumber &&
					el( 'span', { className: PREFIX + 'item' }, crLabel + ' ', el( 'bdi', { className: PREFIX + 'number', dir: 'ltr' }, attributes.crNumber ) ),
				attributes.vatNumber &&
					el( 'span', { className: PREFIX + 'item' }, vatLabel + ' ', el( 'bdi', { className: PREFIX + 'number', dir: 'ltr' }, attributes.vatNumber ) ),
				attributes.verifyUrl &&
					el(
						'span',
						{ className: PREFIX + 'verify' },
						el(
							'svg',
							{ className: 'khazaf-tools-icon', viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false },
							el( 'path', { d: 'M12 3l7.5 3v5.5c0 4.6-3.2 8.2-7.5 9.5-4.3-1.3-7.5-4.9-7.5-9.5V6L12 3ZM8.8 12.2l2.2 2.2 4.3-4.5' } )
						),
						el( 'span', {}, verifyLabel )
					)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
