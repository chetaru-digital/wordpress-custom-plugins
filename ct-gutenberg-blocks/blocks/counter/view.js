/**
 * Counter: count up once when the number scrolls into view. Respects reduced motion.
 */
( function () {
	if ( ! ( 'IntersectionObserver' in window ) || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return; // Server-rendered final value stays.
	}

	const locale = document.documentElement.lang || undefined;

	function format( n, decimals, sep ) {
		return n.toLocaleString( locale, {
			minimumFractionDigits: decimals,
			maximumFractionDigits: decimals,
			useGrouping: sep,
		} );
	}

	function run( node ) {
		const start = parseFloat( node.dataset.start ) || 0;
		const end = parseFloat( node.dataset.end ) || 0;
		const decimals = parseInt( node.dataset.decimals, 10 ) || 0;
		const sep = node.dataset.separator === '1';
		const duration = parseInt( node.dataset.duration, 10 ) || 2000;
		const finalText = node.textContent;
		let t0 = null;

		function step( ts ) {
			if ( t0 === null ) {
				t0 = ts;
			}
			const p = Math.min( ( ts - t0 ) / duration, 1 );
			const eased = 1 - Math.pow( 1 - p, 3 );
			node.textContent = p < 1 ? format( start + ( end - start ) * eased, decimals, sep ) : finalText;
			if ( p < 1 ) {
				window.requestAnimationFrame( step );
			}
		}
		window.requestAnimationFrame( step );
	}

	function init() {
		const io = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						io.unobserve( entry.target );
						run( entry.target );
					}
				} );
			},
			{ threshold: 0.4 }
		);
		document.querySelectorAll( '.ct-counter__value[data-end]' ).forEach( function ( node ) {
			io.observe( node );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
