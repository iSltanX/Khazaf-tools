/**
 * Sticky Add to Cart — shows the bar while the main Add to cart button is
 * out of view, and hands its click to that button.
 *
 * - Simple products: the click goes to the main form's submit button, so the
 *   chosen quantity, WooCommerce's notices and the mini-cart all behave as if
 *   the shopper pressed it. A status message confirms the addition.
 * - Products with options: the page scrolls to the form and focuses its first
 *   field, because options must be chosen there.
 * - With no main form on the page, the link keeps its own URL.
 */
( function () {
	'use strict';

	var FORMS = [
		'form.wp-block-add-to-cart-with-options',
		'form.wp-block-woocommerce-add-to-cart-with-options',
		'.wp-block-add-to-cart-with-options form',
		'.wp-block-woocommerce-add-to-cart-with-options form',
		'.wp-block-add-to-cart-form form.cart',
		'.wp-block-woocommerce-add-to-cart-form form.cart',
		'form.cart',
	];

	function reducedMotion() {
		return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function findForm() {
		for ( var i = 0; i < FORMS.length; i++ ) {
			var form = document.querySelector( FORMS[ i ] );
			if ( form ) {
				return form;
			}
		}
		return null;
	}

	function submitButton( form ) {
		return form.querySelector( 'button[type="submit"], input[type="submit"], .single_add_to_cart_button' );
	}

	function setup( bar ) {
		var form = findForm();
		var target = form ? submitButton( form ) || form : null;
		var button = bar.querySelector( '.wp-block-mizan-tools-sticky-add-to-cart__button' );
		var status = bar.querySelector( '[data-mizan-tools-sticky-status]' );
		var root = document.documentElement;
		var waitingForCart = false;

		bar.hidden = false;
		root.style.setProperty( '--mizan-tools-sticky-height', bar.offsetHeight + 'px' );

		function show( visible ) {
			bar.classList.toggle( 'is-visible', visible );
		}

		if ( target && window.IntersectionObserver ) {
			new window.IntersectionObserver( function ( entries ) {
				show( ! entries[ 0 ].isIntersecting );
			} ).observe( target );
		} else {
			show( true );
		}

		window.addEventListener( 'resize', function () {
			root.style.setProperty( '--mizan-tools-sticky-height', bar.offsetHeight + 'px' );
		} );

		if ( ! form || ! button ) {
			return;
		}

		button.addEventListener( 'click', function ( event ) {
			var submit = submitButton( form );
			var ready = submit && ! submit.disabled && 'true' !== submit.getAttribute( 'aria-disabled' );

			event.preventDefault();

			if ( 'add' === bar.getAttribute( 'data-mizan-tools-sticky' ) && ready && form.checkValidity() ) {
				waitingForCart = true;
				submit.click();
				return;
			}

			form.scrollIntoView( { behavior: reducedMotion() ? 'auto' : 'smooth', block: 'center' } );

			var field = form.querySelector( 'select, input:not([type="hidden"]):not([disabled]), button:not([disabled])' );
			if ( field ) {
				field.focus( { preventScroll: true } );
			}
		} );

		document.addEventListener( 'wc-blocks_added_to_cart', function () {
			if ( waitingForCart && status ) {
				waitingForCart = false;
				status.textContent = '';
				window.setTimeout( function () {
					status.textContent = status.getAttribute( 'data-added' );
				}, 100 );
			}
		} );
	}

	function init() {
		document.querySelectorAll( '[data-mizan-tools-sticky]' ).forEach( setup );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
