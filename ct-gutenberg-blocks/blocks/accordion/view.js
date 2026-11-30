/**
 * Accordion: one-item-open mode + open the item a URL hash points into.
 * Opening/closing itself is native <details>, so the block works without JS.
 */
( function () {
	document.addEventListener(
		'toggle',
		function ( e ) {
			const item = e.target;
			if ( ! ( item instanceof HTMLDetailsElement ) || ! item.open ) {
				return;
			}
			const root = item.parentElement;
			if ( ! root || ! root.matches( '.ct-accordion[data-single]' ) ) {
				return;
			}
			root.querySelectorAll( ':scope > details[open]' ).forEach( function ( other ) {
				if ( other !== item ) {
					other.open = false;
				}
			} );
		},
		true
	);

	function openFromHash() {
		if ( ! window.location.hash ) {
			return;
		}
		let target = null;
		try {
			target = document.querySelector( decodeURIComponent( window.location.hash ) );
		} catch ( err ) {
			return;
		}
		const item = target && target.closest( '.ct-accordion__item' );
		if ( item && ! item.open ) {
			item.open = true;
			target.scrollIntoView();
		}
	}
	window.addEventListener( 'hashchange', openFromHash );
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', openFromHash );
	} else {
		openFromHash();
	}
} )();
