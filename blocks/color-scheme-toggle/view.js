/**
 * Dark Mode Toggle — switches data-khazaf-tools-scheme on <html> and keeps
 * every toggle on the page in step.
 *
 * The choice is stored in this browser's localStorage under
 * "khazaf-tools-color-scheme". It is never sent to the site. Until the visitor
 * chooses, the toggle may follow the device's dark setting.
 */
( function () {
	'use strict';

	var KEY = 'khazaf-tools-color-scheme';
	var ATTRIBUTE = 'data-khazaf-tools-scheme';
	var root = document.documentElement;

	function stored() {
		try {
			var value = window.localStorage.getItem( KEY );
			return 'dark' === value || 'light' === value ? value : '';
		} catch ( error ) {
			return '';
		}
	}

	function store( value ) {
		try {
			window.localStorage.setItem( KEY, value );
		} catch ( error ) {}
	}

	function isDark() {
		return 'dark' === root.getAttribute( ATTRIBUTE );
	}

	function buttons() {
		return Array.prototype.slice.call( document.querySelectorAll( '.wp-block-khazaf-tools-color-scheme-toggle__button' ) );
	}

	function sync() {
		var pressed = isDark() ? 'true' : 'false';
		buttons().forEach( function ( button ) {
			button.setAttribute( 'aria-pressed', pressed );
		} );
	}

	function apply( scheme ) {
		root.setAttribute( ATTRIBUTE, scheme );
		sync();
	}

	function init() {
		var toggles = document.querySelectorAll( '[data-khazaf-tools-scheme-toggle]' );
		if ( ! toggles.length ) {
			return;
		}

		var follow = 'follow' === toggles[ 0 ].getAttribute( 'data-khazaf-tools-scheme-toggle' );
		var media = window.matchMedia ? window.matchMedia( '(prefers-color-scheme: dark)' ) : null;

		// The head script already did this on block themes; repeat it for the rest.
		if ( ! root.hasAttribute( ATTRIBUTE ) ) {
			var initial = stored() || ( follow && media && media.matches ? 'dark' : '' );
			if ( initial ) {
				root.setAttribute( ATTRIBUTE, initial );
			}
		}

		buttons().forEach( function ( button ) {
			button.hidden = false;
			button.addEventListener( 'click', function () {
				var next = isDark() ? 'light' : 'dark';
				store( next );
				apply( next );
			} );
		} );

		if ( follow && media && media.addEventListener ) {
			media.addEventListener( 'change', function ( event ) {
				if ( ! stored() ) {
					apply( event.matches ? 'dark' : 'light' );
				}
			} );
		}

		sync();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
