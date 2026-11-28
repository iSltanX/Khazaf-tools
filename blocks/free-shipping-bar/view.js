/**
 * Free Shipping Progress — keeps the bar in step with the cart.
 *
 * The page is rendered with the current cart. After that, whenever the cart
 * changes (a product added from a list, a quantity changed in the mini-cart,
 * the cart or checkout block updated), the block asks the site's own REST
 * route for the new progress and redraws itself. Nothing is sent anywhere
 * else.
 */
( function () {
	'use strict';

	var SELECTOR = '[data-khazaf-tools-free-shipping]';
	var PREFIX = 'wp-block-khazaf-tools-free-shipping-bar__';
	var STATUSES = /\bis-(empty|progress|reached|not-needed|none)\b/g;
	var timer = 0;
	var request = 0;
	var watchingStore = false;

	function blocks() {
		return Array.prototype.slice.call( document.querySelectorAll( SELECTOR ) );
	}

	function options( block ) {
		try {
			return JSON.parse( block.getAttribute( 'data-khazaf-tools-free-shipping' ) ) || {};
		} catch ( error ) {
			return {};
		}
	}

	function apply( view ) {
		var status = view && view.status ? view.status : 'none';

		blocks().forEach( function ( block ) {
			var settings = options( block );
			var hide =
				'none' === status ||
				'not-needed' === status ||
				( 'empty' === status && ! settings.empty ) ||
				( 'reached' === status && ! settings.reached );

			block.className = ( block.className.replace( STATUSES, '' ) + ' is-' + status ).replace( /\s+/g, ' ' ).trim();
			block.hidden = hide;

			if ( hide ) {
				return;
			}

			var text = block.querySelector( '.' + PREFIX + 'text' );
			var track = block.querySelector( '.' + PREFIX + 'track' );
			var fill = block.querySelector( '.' + PREFIX + 'fill' );
			var mark = block.querySelector( '.' + PREFIX + 'mark' );

			// The message is built and escaped by the site itself (wp_kses).
			if ( text && text.innerHTML !== view.message ) {
				text.innerHTML = view.message;
			}

			if ( track ) {
				track.hidden = 'empty' === status;
				track.setAttribute( 'aria-valuemax', view.max );
				track.setAttribute( 'aria-valuenow', view.now );
				track.setAttribute( 'aria-valuetext', view.valuetext );
			}

			if ( fill ) {
				fill.style.inlineSize = view.percent + '%';
			}

			if ( mark ) {
				mark.style.insetInlineStart = view.percent + '%';
			}
		} );
	}

	function refresh() {
		var current = ++request;

		if ( ! window.wp || ! window.wp.apiFetch || ! blocks().length ) {
			return;
		}

		window.wp
			.apiFetch( { path: '/khazaf-tools/v1/free-shipping' } )
			.then( function ( view ) {
				// A slower answer to an older request must not overwrite a newer one.
				if ( current === request ) {
					apply( view );
				}
			} )
			.catch( function ( error ) {
				// What the page was rendered with may no longer hold (the cart or
				// the address changed), so the bar hides until an answer comes.
				if ( current === request ) {
					apply( null );
				}

				// On a site in debug mode, say why it was not refreshed.
				var debugging = blocks().some( function ( block ) {
					return !! options( block ).debug;
				} );
				if ( debugging && window.console && window.console.warn ) {
					window.console.warn( 'Khazaf Tools: the free-shipping bar could not be refreshed.', error );
				}
			} );
	}

	function cookie( name ) {
		var match = document.cookie.match( new RegExp( '(?:^|; )' + name + '=([^;]*)' ) );
		return match ? decodeURIComponent( match[ 1 ] ) : '';
	}

	// A page cache may serve HTML built for another visitor's cart. WooCommerce
	// keeps the current cart's hash in a cookie; when it differs, ask again.
	function servedFromAnotherCart() {
		return blocks().some( function ( block ) {
			return ( options( block ).cart || '' ) !== cookie( 'woocommerce_cart_hash' );
		} );
	}

	function schedule( delay ) {
		window.clearTimeout( timer );
		timer = window.setTimeout( refresh, delay );
	}

	// The cart and checkout blocks keep the cart in the wc/store/cart data store.
	function watchCartStore() {
		var data = window.wp && window.wp.data;
		var last = null;

		if ( watchingStore || ! data || ! data.select || ! data.subscribe ) {
			return;
		}

		watchingStore = true;
		data.subscribe( function () {
			var store;

			try {
				store = data.select( 'wc/store/cart' );
			} catch ( error ) {
				return;
			}

			if ( ! store || ! store.getCartTotals ) {
				return;
			}

			var key = JSON.stringify( store.getCartTotals() );

			if ( null !== last && key !== last ) {
				schedule( 250 );
			}

			last = key;
		} );
	}

	// The mini-cart button shows the item count (and maybe the total); when it
	// changes, so did the cart. The whole block is watched because the badge
	// itself can be added, removed or replaced.
	function watchMiniCart() {
		if ( ! window.MutationObserver ) {
			return;
		}

		var nodes = document.querySelectorAll( '.wc-block-mini-cart' );

		// What the shopper sees: the count, the total and the button's label.
		// Hydration rewrites the same values, which must not count as a change.
		function snapshot() {
			return Array.prototype.map
				.call( nodes, function ( node ) {
					var button = node.querySelector( 'button' );
					return node.textContent + '|' + ( button ? button.getAttribute( 'aria-label' ) : '' );
				} )
				.join( '#' );
		}

		var last = snapshot();
		var observer = new window.MutationObserver( function () {
			var current = snapshot();
			if ( current !== last ) {
				last = current;
				schedule( 250 );
			}
		} );

		nodes.forEach( function ( node ) {
			observer.observe( node, {
				childList: true,
				characterData: true,
				subtree: true,
				attributes: true,
				attributeFilter: [ 'hidden', 'aria-label' ],
			} );
		} );
	}

	function init() {
		if ( ! blocks().length ) {
			return;
		}

		[ 'wc-blocks_added_to_cart', 'wc-blocks_removed_from_cart' ].forEach( function ( name ) {
			document.addEventListener( name, function () {
				schedule( 250 );
			} );
		} );

		if ( window.jQuery ) {
			window.jQuery( document.body ).on( 'added_to_cart removed_from_cart updated_cart_totals updated_wc_div', function () {
				schedule( 250 );
			} );
		}

		// A page restored from the back/forward cache may show an older cart.
		window.addEventListener( 'pageshow', function ( event ) {
			if ( event.persisted ) {
				schedule( 0 );
			}
		} );

		watchCartStore();
		watchMiniCart();

		// Some stores load the cart data store late; look for it once more.
		window.addEventListener( 'load', watchCartStore );

		if ( servedFromAnotherCart() ) {
			schedule( 0 );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
