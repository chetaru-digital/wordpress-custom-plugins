/**
 * Table of Contents:
 *  - fallback: builds the list from the DOM when the TOC sits outside post content,
 *  - highlights the section currently in view.
 */
( function () {
	function slugify( text, used ) {
		let base = text.toLowerCase().normalize( 'NFKD' ).replace( /[̀-ͯ]/g, '' )
			.replace( /[^a-z0-9\s-]/g, '' ).trim().replace( /[\s-]+/g, '-' ) || 'section';
		if ( /^[0-9]/.test( base ) ) {
			base = 'section-' + base;
		}
		let id = base;
		let n = 2;
		while ( used[ id ] || document.getElementById( id ) ) {
			id = base + '-' + n++;
		}
		used[ id ] = true;
		return id;
	}

	function buildFallback( toc ) {
		const levels = ( toc.dataset.levels || '2,3' ).split( ',' ).map( Number );
		const manual = toc.dataset.mode === 'manual';
		let anchors = [];
		try {
			anchors = JSON.parse( toc.dataset.anchors || '[]' );
		} catch ( e ) {}
		const scope = toc.closest( 'main' ) || document.querySelector( 'main' ) || document.body;
		const selector = manual ? 'h2,h3,h4,h5,h6' : levels.map( ( l ) => 'h' + l ).join( ',' );
		const used = {};
		const items = [];

		scope.querySelectorAll( selector ).forEach( function ( h ) {
			if ( h.closest( '.ct-toc' ) || h.classList.contains( 'ct-toc-exclude' ) ) {
				return;
			}
			const listed = !! h.id && anchors.indexOf( h.id ) !== -1;
			if ( manual ? ! listed : listed ) {
				return;
			}
			const text = h.textContent.trim();
			if ( ! text ) {
				return;
			}
			if ( ! h.id ) {
				h.id = slugify( text, used );
			}
			items.push( { level: parseInt( h.tagName.substring( 1 ), 10 ), text: text, id: h.id } );
		} );
		if ( ! items.length ) {
			return;
		}

		const min = Math.min.apply( null, items.map( ( i ) => i.level ) );
		const root = document.createElement( 'ol' );
		root.className = 'ct-toc__list';
		const stack = [ root ];
		let lastLi = null;

		items.forEach( function ( item ) {
			const depth = item.level - min;
			while ( stack.length - 1 < depth ) {
				const sub = document.createElement( 'ol' );
				sub.className = 'ct-toc__sublist';
				if ( ! lastLi ) {
					lastLi = document.createElement( 'li' );
					lastLi.className = 'ct-toc__item';
					stack[ stack.length - 1 ].appendChild( lastLi );
				}
				lastLi.appendChild( sub );
				stack.push( sub );
				lastLi = null;
			}
			while ( stack.length - 1 > depth ) {
				stack.pop();
			}
			const li = document.createElement( 'li' );
			li.className = 'ct-toc__item';
			const a = document.createElement( 'a' );
			a.className = 'ct-toc__link';
			a.href = '#' + item.id;
			a.textContent = item.text;
			li.appendChild( a );
			stack[ stack.length - 1 ].appendChild( li );
			lastLi = li;
		} );

		( toc.querySelector( '.ct-toc__details' ) || toc ).appendChild( root );
	}

	function highlight( toc ) {
		if ( ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		const links = Array.prototype.slice.call( toc.querySelectorAll( '.ct-toc__link[href^="#"]' ) );
		const map = new Map();
		links.forEach( function ( link ) {
			let target = null;
			try {
				target = document.getElementById( decodeURIComponent( link.getAttribute( 'href' ).slice( 1 ) ) );
			} catch ( e ) {}
			if ( target ) {
				map.set( target, link );
			}
		} );
		if ( ! map.size ) {
			return;
		}
		const visible = new Set();
		const order = Array.from( map.keys() );
		const io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) {
				if ( e.isIntersecting ) visible.add( e.target );
				else visible.delete( e.target );
			} );
			const current = order.find( ( h ) => visible.has( h ) );
			if ( current ) {
				links.forEach( ( l ) => l.classList.remove( 'is-active' ) );
				map.get( current ).classList.add( 'is-active' );
			}
		}, { rootMargin: '0px 0px -65% 0px' } );
		order.forEach( ( h ) => io.observe( h ) );
	}

	function init() {
		document.querySelectorAll( '.ct-toc' ).forEach( function ( toc ) {
			if ( ! toc.querySelector( '.ct-toc__list' ) ) {
				buildFallback( toc );
			}
			// Apply the block's scroll offset to its targets.
			const offset = getComputedStyle( toc ).getPropertyValue( '--ct-toc-offset' ).trim();
			if ( offset ) {
				document.documentElement.style.setProperty( '--ct-toc-offset', offset );
			}
			if ( toc.dataset.highlight === '1' ) {
				highlight( toc );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
