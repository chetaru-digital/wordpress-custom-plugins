/**
 * Tabs: click + arrow-key navigation (WAI-ARIA tabs pattern) and deep links (#panel-id or
 * any element inside a panel).
 */
( function () {
	function init( root ) {
		const tabs = Array.prototype.slice.call( root.querySelectorAll( ':scope > .ct-tabs__nav > [role="tab"]' ) );
		const panels = tabs.map( function ( tab ) {
			return document.getElementById( tab.getAttribute( 'aria-controls' ) );
		} );

		function activate( index, focus ) {
			tabs.forEach( function ( tab, i ) {
				const on = i === index;
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				tab.tabIndex = on ? 0 : -1;
				tab.classList.toggle( 'is-active', on );
				if ( panels[ i ] ) {
					panels[ i ].hidden = ! on;
				}
			} );
			if ( focus ) {
				tabs[ index ].focus();
			}
		}

		tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				activate( i, false );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				let next = null;
				if ( e.key === 'ArrowRight' ) next = ( i + 1 ) % tabs.length;
				else if ( e.key === 'ArrowLeft' ) next = ( i - 1 + tabs.length ) % tabs.length;
				else if ( e.key === 'Home' ) next = 0;
				else if ( e.key === 'End' ) next = tabs.length - 1;
				if ( next !== null ) {
					e.preventDefault();
					activate( next, true );
				}
			} );
		} );

		return function fromHash( target ) {
			const idx = panels.findIndex( function ( p ) {
				return p && ( p === target || p.contains( target ) );
			} );
			if ( idx !== -1 ) {
				activate( idx, false );
				return true;
			}
			return false;
		};
	}

	function boot() {
		const handlers = Array.prototype.map.call( document.querySelectorAll( '.ct-tabs' ), init );

		function onHash() {
			if ( ! window.location.hash ) {
				return;
			}
			let target = null;
			try {
				target = document.querySelector( decodeURIComponent( window.location.hash ) );
			} catch ( err ) {
				return;
			}
			if ( ! target ) {
				return;
			}
			// Outer tabs first, so nested panels become visible top-down.
			handlers.forEach( function ( h ) {
				h( target );
			} );
			target.scrollIntoView();
		}
		window.addEventListener( 'hashchange', onHash );
		onHash();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
