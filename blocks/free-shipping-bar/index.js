/**
 * Free Shipping Progress — editor.
 *
 * The preview uses a sample cart; the storefront always shows the real one.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var sprintf = i18n.sprintf;
	var data = window.mizanToolsEditor || {};
	var PREFIX = 'wp-block-mizan-tools-free-shipping-bar__';

	function truckIcon() {
		return el(
			'svg',
			{ className: 'mizan-tools-icon', viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': true, focusable: false },
			el( 'path', { d: 'M2.5 6.5h11v9h-11zM13.5 9.5h4l3 3.2v2.8h-7M6.5 18.5a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6ZM17 18.5a1.8 1.8 0 1 0 0-3.6 1.8 1.8 0 0 0 0 3.6Z' } )
		);
	}

	blocks.registerBlockType( 'mizan-tools/free-shipping-bar', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var rule = data.freeShipping;
			var blockProps = blockEditor.useBlockProps( { className: 'is-progress' } );

			var inspector = el(
				blockEditor.InspectorControls,
				{},
				el(
					components.PanelBody,
					{ title: __( 'Display', 'mizan-tools' ) },
					rule &&
						el(
							'p',
							{ className: 'components-base-control__help' },
							sprintf(
								/* translators: 1: minimum order amount for free shipping. 2: shipping zone name. */
								__( 'Free shipping starts at %1$s in the “%2$s” shipping zone. The preview uses a sample cart.', 'mizan-tools' ),
								rule.threshold,
								rule.zone
							)
						),
					el( components.ToggleControl, {
						label: __( 'Show when the cart is empty', 'mizan-tools' ),
						help: __( 'Tells shoppers the free-shipping amount before they add anything.', 'mizan-tools' ),
						checked: !! attributes.showWhenEmpty,
						onChange: function ( value ) {
							props.setAttributes( { showWhenEmpty: value } );
						},
						__nextHasNoMarginBottom: true,
					} ),
					el( components.ToggleControl, {
						label: __( 'Show once free shipping is reached', 'mizan-tools' ),
						checked: !! attributes.showWhenReached,
						onChange: function ( value ) {
							props.setAttributes( { showWhenReached: value } );
						},
						__nextHasNoMarginBottom: true,
					} )
				)
			);

			if ( ! rule ) {
				return el(
					'div',
					blockProps,
					inspector,
					el(
						components.Notice,
						{ status: 'warning', isDismissible: false },
						__( 'No free shipping method with a minimum order amount was found for your store’s address, so this block shows nothing on the storefront. Add one in WooCommerce → Settings → Shipping.', 'mizan-tools' )
					)
				);
			}

			var percent = data.samplePercentDone || 90;

			return el(
				'div',
				blockProps,
				inspector,
				el(
					'p',
					{ className: PREFIX + 'message' },
					truckIcon(),
					el(
						'span',
						{ className: PREFIX + 'text' },
						element.createInterpolateElement(
							/* translators: %s: amount left to reach free shipping, with currency. */
							sprintf( __( 'Add %s to get <strong>free shipping</strong>.', 'mizan-tools' ), data.sampleRemaining ),
							{ strong: el( 'strong' ) }
						)
					)
				),
				el(
					'div',
					{ className: PREFIX + 'track', 'aria-hidden': true },
					el( 'span', { className: PREFIX + 'fill', style: { inlineSize: percent + '%' } } ),
					el( 'span', { className: PREFIX + 'mark', style: { insetInlineStart: percent + '%' } } )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
