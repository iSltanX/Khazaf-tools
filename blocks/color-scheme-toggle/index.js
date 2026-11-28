/**
 * Dark Mode Toggle — editor.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var sprintf = i18n.sprintf;
	var data = window.khazafToolsEditor || {};
	var variations = data.variations || [];

	// Only a dark variation can be picked: the storefront passes over a light one.
	var darkVariations = variations.filter( function ( variation ) {
		return !! variation.dark;
	} );

	function titleOf( slug ) {
		for ( var i = 0; i < variations.length; i++ ) {
			if ( variations[ i ].slug === slug ) {
				return variations[ i ].title;
			}
		}
		return '';
	}

	function isDark( slug ) {
		for ( var i = 0; i < darkVariations.length; i++ ) {
			if ( darkVariations[ i ].slug === slug ) {
				return true;
			}
		}
		return false;
	}

	blocks.registerBlockType( 'khazaf-tools/color-scheme-toggle', {
		edit: function ( props ) {
			var attributes = props.attributes;
			// A light variation saved before is shown, and used, as automatic.
			var picked = isDark( attributes.variation ) ? attributes.variation : '';
			var chosen = picked || data.defaultDark || '';
			var options = [
				{
					value: '',
					label: data.defaultDark
						? /* translators: %s: name of the style variation picked automatically. */
						  sprintf( __( 'Automatic (%s)', 'khazaf-tools' ), titleOf( data.defaultDark ) )
						: __( 'Automatic', 'khazaf-tools' ),
				},
			].concat(
				darkVariations.map( function ( variation ) {
					return { value: variation.slug, label: variation.title };
				} )
			);

			var notice = null;
			if ( data.siteIsDark ) {
				notice = __( 'Your site already uses a dark style, so the toggle does not show on the storefront.', 'khazaf-tools' );
			} else if ( ! chosen ) {
				notice = __( 'Your theme has no dark style variation, so the toggle does not show on the storefront.', 'khazaf-tools' );
			}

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
							label: __( 'Dark style', 'khazaf-tools' ),
							help: __( 'The style variation of your theme that the toggle switches to.', 'khazaf-tools' ),
							value: picked,
							options: options,
							onChange: function ( value ) {
								props.setAttributes( { variation: value } );
							},
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
						} ),
						el( components.ToggleControl, {
							label: __( 'Follow the device setting', 'khazaf-tools' ),
							help: __( 'Until visitors choose, use dark mode when their device is set to dark.', 'khazaf-tools' ),
							checked: !! attributes.followSystem,
							onChange: function ( value ) {
								props.setAttributes( { followSystem: value } );
							},
							__nextHasNoMarginBottom: true,
						} ),
						el( components.ToggleControl, {
							label: __( 'Show the label', 'khazaf-tools' ),
							help: __( 'Without it, the label is still read by screen readers.', 'khazaf-tools' ),
							checked: !! attributes.showLabel,
							onChange: function ( value ) {
								props.setAttributes( { showLabel: value } );
							},
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				notice && el( components.Notice, { status: 'warning', isDismissible: false }, notice ),
				el(
					'span',
					{ className: 'wp-block-khazaf-tools-color-scheme-toggle__button', 'aria-hidden': true },
					el(
						'svg',
						{ className: 'khazaf-tools-icon', viewBox: '0 0 24 24', width: 24, height: 24, focusable: false },
						el( 'path', { d: 'M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z' } )
					),
					attributes.showLabel && el( 'span', {}, __( 'Dark mode', 'khazaf-tools' ) )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
