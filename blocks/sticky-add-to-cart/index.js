/**
 * Sticky Add to Cart — editor. The bar only exists on the storefront, so
 * the editor shows what it does instead of a fixed bar over the canvas.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'mizan-tools/sticky-add-to-cart', {
		edit: function ( props ) {
			return el(
				'div',
				blockEditor.useBlockProps( { className: 'is-editor-preview' } ),
				el(
					blockEditor.InspectorControls,
					{},
					el(
						components.PanelBody,
						{ title: __( 'Settings', 'mizan-tools' ) },
						el( components.ToggleControl, {
							label: __( 'Show on large screens too', 'mizan-tools' ),
							help: __( 'By default the bar appears only on screens narrower than 782 pixels.', 'mizan-tools' ),
							checked: !! props.attributes.showOnLargeScreens,
							onChange: function ( value ) {
								props.setAttributes( { showOnLargeScreens: value } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					components.Placeholder,
					{ icon: 'cart', label: __( 'Sticky Add to Cart', 'mizan-tools' ) },
					__( 'On product pages, phones show the price and an Add to cart button at the bottom of the screen while the main button is scrolled out of view. It does not appear for grouped or external products, nor for products that are out of stock.', 'mizan-tools' )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
