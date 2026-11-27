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
 * - The price follows the page: when the shopper picks options and
 *   WooCommerce shows that variation's price, the bar shows the same one.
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

	// Where WooCommerce itself writes the price of the selected variation:
	// the Product Price block in block templates, and the variation price
	// under the options in the classic form.
	var PRICE_SOURCES = [
		'[data-wp-interactive="woocommerce/product-elements"] .wc-block-components-product-price',
		'form.variations_form .woocommerce-variation-price',
	];

	function copyNodes( from, to ) {
		while ( to.firstChild ) {
			to.removeChild( to.firstChild );
		}
		Array.prototype.forEach.call( from, function ( node ) {
			to.appendChild( node.cloneNode( true ) );
		} );
	}

	/**
	 * Keeps the bar's price equal to the price the page shows. The nodes are
	 * copied from the page as WooCommerce printed them; nothing is parsed or
	 * fetched here. With no such element, the price printed by the server stays.
	 */
	function followPrice( bar ) {
		var price = bar.querySelector( '[data-khazaf-tools-sticky-price]' );
		var sources = [];

		if ( ! price || ! window.MutationObserver ) {
			return;
		}

		PRICE_SOURCES.forEach( function ( selector ) {
			Array.prototype.forEach.call( document.querySelectorAll( selector ), function ( node ) {
				if ( ! bar.contains( node ) ) {
					sources.push( node );
				}
			} );
		} );

		if ( ! sources.length ) {
			return;
		}

		var original = document.createDocumentFragment();
		copyNodes( price.childNodes, original );

		function sync() {
			var current = null;
			for ( var i = sources.length - 1; i >= 0; i-- ) {
				if ( sources[ i ].textContent.trim() ) {
					current = sources[ i ];
				}
			}
			copyNodes( current ? current.childNodes : original.childNodes, price );
			bar.ownerDocument.documentElement.style.setProperty( '--khazaf-tools-sticky-height', bar.offsetHeight + 'px' );
		}

		var observer = new window.MutationObserver( sync );
		sources.forEach( function ( node ) {
			observer.observe( node, { childList: true, subtree: true, characterData: true } );
		} );
		sync();
	}

	function submitButton( form ) {
		return form.querySelector( 'button[type="submit"], input[type="submit"], .single_add_to_cart_button' );
	}

	function setup( bar ) {
		var form = findForm();
		var target = form ? submitButton( form ) || form : null;
		var button = bar.querySelector( '.wp-block-khazaf-tools-sticky-add-to-cart__button' );
		var status = bar.querySelector( '[data-khazaf-tools-sticky-status]' );
		var root = document.documentElement;
		var waitingForCart = false;

		bar.hidden = false;
		root.style.setProperty( '--khazaf-tools-sticky-height', bar.offsetHeight + 'px' );
		followPrice( bar );

		// Browsers differ on when they scroll to a focused control, and on the
		// box they scroll into view: some leave a control that is already
		// partly in view where it is, with its lower edge under the bar. Then
		// the page is moved by exactly what the bar covers, and a little air.
		function clear( control ) {
			var edge = bar.getBoundingClientRect();
			var air = 8;

			if ( ! bar.classList.contains( 'is-visible' ) || ! edge.height || ! control || control === document.body || ! control.getBoundingClientRect || bar.contains( control ) ) {
				return;
			}

			var box = control.getBoundingClientRect();
			var covered = box.bottom - edge.top;

			// Only what can fit above the bar; a taller element stays put.
			if ( covered >= 1 && box.top < edge.bottom && box.height + air < edge.top ) {
				window.scrollBy( 0, Math.ceil( covered ) + air );
			}
		}

		function show( visible ) {
			bar.classList.toggle( 'is-visible', visible );

			// The bar can appear after the page scrolled to a focused control,
			// when that scroll took the main button out of view: look again.
			if ( visible && window.requestAnimationFrame ) {
				window.requestAnimationFrame( function () {
					clear( document.activeElement );
				} );
			}
		}

		if ( target && window.IntersectionObserver ) {
			new window.IntersectionObserver( function ( entries ) {
				show( ! entries[ 0 ].isIntersecting );
			} ).observe( target );
		} else {
			show( true );
		}

		window.addEventListener( 'resize', function () {
			root.style.setProperty( '--khazaf-tools-sticky-height', bar.offsetHeight + 'px' );
		} );

		// Some browsers scroll to the control after the focus event, and to a
		// text field once more when they place the caret. So the check runs
		// now and again shortly after, while the control still has focus. It
		// stops there: later the shopper's own scrolling is left alone.
		document.addEventListener( 'focusin', function ( event ) {
			var control = event.target;

			clear( control );

			[ 60, 180, 360 ].forEach( function ( delay ) {
				window.setTimeout( function () {
					if ( control === document.activeElement ) {
						clear( control );
					}
				}, delay );
			} );
		} );

		if ( ! form || ! button ) {
			return;
		}

		button.addEventListener( 'click', function ( event ) {
			var submit = submitButton( form );
			var ready = submit && ! submit.disabled && 'true' !== submit.getAttribute( 'aria-disabled' );

			event.preventDefault();

			if ( 'add' === bar.getAttribute( 'data-khazaf-tools-sticky' ) && ready && form.checkValidity() ) {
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
		document.querySelectorAll( '[data-khazaf-tools-sticky]' ).forEach( setup );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
