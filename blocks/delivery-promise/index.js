/**
 * Delivery Promise — editor.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var PREFIX = 'wp-block-khazaf-tools-delivery-promise__';
	var ICONS = {
		truck: 'M2.5 6.5h11v9h-11zM13.5 9.5h4l3 3.2v2.8h-7M6.5 18.5a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6ZM17 18.5a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6Z',
		clock: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 7v5l3.5 2',
		store: 'M4 9.5V20h16V9.5M3 9.5l1.8-5h14.4l1.8 5M3 9.5c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3M9.5 20v-5h5v5',
	};

	blocks.registerBlockType( 'khazaf-tools/delivery-promise', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var icon = ICONS[ attributes.icon ];

			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'Settings', 'khazaf-tools' ) },
						el( components.SelectControl, {
							label: __( 'Icon', 'khazaf-tools' ),
							value: attributes.icon,
							options: [
								{ value: 'truck', label: __( 'Delivery truck', 'khazaf-tools' ) },
								{ value: 'clock', label: __( 'Clock', 'khazaf-tools' ) },
								{ value: 'store', label: __( 'Store pickup', 'khazaf-tools' ) },
								{ value: 'none', label: __( 'No icon', 'khazaf-tools' ) },
							],
							onChange: function ( value ) {
								props.setAttributes( { icon: value } );
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( components.ToggleControl, {
							label: __( 'Hide on products that cannot be sent now', 'khazaf-tools' ),
							help: __( 'The promise is hidden on the page of a product that is out of stock or on backorder, going by the product’s stock status. A product with options counts as such only when none of its options is in stock.', 'khazaf-tools' ),
							checked: false !== props.attributes.hideWhenUnavailable,
							onChange: function ( value ) {
								props.setAttributes( { hideWhenUnavailable: value } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'The block shows the two lines as you write them, and nothing when both are empty.', 'khazaf-tools' )
						)
					)
				),
				icon &&
					el(
						'svg',
						{ className: 'khazaf-tools-icon', viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false },
						el( 'path', { d: icon } )
					),
				el(
					'div',
					{ className: PREFIX + 'text' },
					el( blockEditor.RichText, {
						tagName: 'p',
						className: PREFIX + 'title',
						value: attributes.title,
						allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
						placeholder: __( 'Your promise, e.g. Delivered in 1–3 business days', 'khazaf-tools' ),
						'aria-label': __( 'Delivery promise', 'khazaf-tools' ),
						onChange: function ( value ) {
							props.setAttributes( { title: value } );
						},
					} ),
					el( blockEditor.RichText, {
						tagName: 'p',
						className: PREFIX + 'details',
						value: attributes.details,
						allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
						placeholder: __( 'Details, e.g. Same-day delivery in the city for orders placed before 2 pm', 'khazaf-tools' ),
						'aria-label': __( 'Delivery details', 'khazaf-tools' ),
						onChange: function ( value ) {
							props.setAttributes( { details: value } );
						},
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
