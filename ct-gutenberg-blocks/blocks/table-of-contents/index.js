( function ( wp ) {
	const { el, T, plainText } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useSelect, useDispatch } = wp.data;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl, CheckboxControl, BaseControl, RangeControl, RadioControl, Button, Flex } = wp.components;

	/** Collect core/heading blocks (recursively) as a JSON string, so useSelect stays stable. */
	function collectHeadings( select ) {
		const out = [];
		const walk = ( blocks ) => blocks.forEach( ( b ) => {
			if ( b.name === 'core/heading' ) {
				const level = b.attributes.level || 2;
				if ( level >= 2 && level <= 6 ) {
					out.push( {
						clientId: b.clientId,
						level,
						text: plainText( b.attributes.content ),
						anchor: b.attributes.anchor || '',
						excludedByClass: /(^|\s)ct-toc-exclude(\s|$)/.test( b.attributes.className || '' ),
					} );
				}
			}
			if ( b.innerBlocks && b.innerBlocks.length ) {
				walk( b.innerBlocks );
			}
		} );
		walk( select( 'core/block-editor' ).getBlocks() );
		return JSON.stringify( out );
	}

	function slugify( text ) {
		let s = String( text ).toLowerCase().normalize( 'NFKD' ).replace( /[̀-ͯ]/g, '' )
			.replace( /[^a-z0-9\s-]/g, '' ).trim().replace( /[\s-]+/g, '-' ) || 'section';
		if ( /^[0-9]/.test( s ) ) {
			s = 'section-' + s;
		}
		return s;
	}

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const all = JSON.parse( useSelect( collectHeadings, [] ) ).filter( ( h ) => h.text && ! h.excludedByClass );
		const { updateBlockAttributes, selectBlock } = useDispatch( 'core/block-editor' );
		const manual = a.mode === 'manual';

		// Headings offered in the picker, and whether each one is in the TOC.
		const candidates = manual ? all : all.filter( ( h ) => a.levels.indexOf( h.level ) !== -1 );
		const isIncluded = ( h ) => ( manual
			? !! h.anchor && a.included.indexOf( h.anchor ) !== -1
			: ! ( h.anchor && a.excluded.indexOf( h.anchor ) !== -1 ) );
		const shown = candidates.filter( isIncluded );
		const min = candidates.length ? Math.min.apply( null, candidates.map( ( h ) => h.level ) ) : 2;

		/** Give a heading a permanent anchor (stored on the heading block) so the selection survives text edits. */
		function ensureAnchor( h, taken ) {
			if ( h.anchor ) {
				return h.anchor;
			}
			const base = slugify( h.text );
			let anchor = base;
			let n = 2;
			while ( taken.has( anchor ) ) {
				anchor = base + '-' + n++;
			}
			taken.add( anchor );
			updateBlockAttributes( h.clientId, { anchor } );
			return anchor;
		}

		function setIncluded( list, on ) {
			const key = manual ? 'included' : 'excluded';
			const addToList = manual ? on : ! on;
			// Only headings being added to the list need a stored anchor.
			const taken = new Set( all.map( ( h ) => h.anchor ).filter( Boolean ) );
			const anchors = addToList
				? list.map( ( h ) => ensureAnchor( h, taken ) )
				: list.map( ( h ) => h.anchor ).filter( Boolean );
			let next = a[ key ].filter( ( x ) => anchors.indexOf( x ) === -1 );
			if ( addToList ) {
				next = next.concat( anchors );
			}
			setAttributes( { [ key ]: next } );
		}

		const toggleLevel = ( level, on ) => {
			const next = a.levels.filter( ( l ) => l !== level );
			if ( on ) {
				next.push( level );
			}
			next.sort();
			setAttributes( { levels: next.length ? next : [ 2 ] } );
		};

		const picker = candidates.length
			? el( 'div', { className: 'ct-toc-picker' },
				el( Flex, { justify: 'flex-start', className: 'ct-toc-picker__bulk' },
					el( Button, { variant: 'link', onClick: () => setIncluded( candidates, true ) }, __( 'Select all', T ) ),
					el( Button, { variant: 'link', onClick: () => setIncluded( candidates, false ) }, __( 'Select none', T ) )
				),
				candidates.map( ( h ) => el( 'div', {
					key: h.clientId,
					className: 'ct-toc-picker__row',
					style: { paddingLeft: ( h.level - min ) * 16 + 'px' },
				},
				el( CheckboxControl, {
					__nextHasNoMarginBottom: true,
					label: el( Fragment, null, el( 'span', { className: 'ct-toc-picker__level' }, 'H' + h.level ), ' ', h.text ),
					checked: isIncluded( h ),
					onChange: ( on ) => setIncluded( [ h ], on ),
				} ) ) )
			)
			: el( 'p', { className: 'components-base-control__help' }, manual
				? __( 'No headings on this page yet.', T )
				: __( 'No headings of the selected levels on this page yet.', T ) );

		const blockProps = useBlockProps( {
			className: 'ct-gb ct-toc' + ( a.numbered ? ' is-numbered' : '' ),
		} );

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Headings', T ) },
					el( RadioControl, {
						label: __( 'Which headings?', T ),
						selected: a.mode,
						options: [
							{ label: __( 'Automatic — all headings of the chosen levels (untick to hide)', T ), value: 'auto' },
							{ label: __( 'Manual — only the headings I tick', T ), value: 'manual' },
						],
						onChange: ( v ) => {
							if ( v === 'manual' && ! a.included.length ) {
								// Start manual mode from what is currently shown.
								const taken = new Set( all.map( ( h ) => h.anchor ).filter( Boolean ) );
								setAttributes( { mode: v, included: shown.map( ( h ) => ensureAnchor( h, taken ) ) } );
							} else {
								setAttributes( { mode: v } );
							}
						},
					} ),
					! manual && el( BaseControl, { label: __( 'Heading levels', T ), id: 'ct-gb-toc-levels' },
						el( Flex, { justify: 'flex-start', wrap: true },
							[ 2, 3, 4, 5, 6 ].map( ( l ) => el( CheckboxControl, {
								key: l,
								__nextHasNoMarginBottom: true,
								label: 'H' + l,
								checked: a.levels.indexOf( l ) !== -1,
								onChange: ( on ) => toggleLevel( l, on ),
							} ) )
						)
					),
					el( BaseControl, { label: __( 'Select headings', T ), id: 'ct-gb-toc-picker' }, picker ),
					el( ToggleControl, { label: __( 'Numbered (1, 1.1, 1.2…)', T ), checked: a.numbered, onChange: ( v ) => setAttributes( { numbered: v } ) } )
				),
				el( PanelBody, { title: __( 'Behaviour', T ), initialOpen: false },
					el( ToggleControl, { label: __( 'Collapsible', T ), checked: a.collapsible, onChange: ( v ) => setAttributes( { collapsible: v } ) } ),
					a.collapsible && el( ToggleControl, { label: __( 'Start collapsed', T ), checked: a.startCollapsed, onChange: ( v ) => setAttributes( { startCollapsed: v } ) } ),
					el( ToggleControl, {
						label: __( 'Sticky (for sidebars / columns)', T ),
						help: __( 'Stays visible while scrolling. Place the TOC in a column next to the content.', T ),
						checked: a.sticky,
						onChange: ( v ) => setAttributes( { sticky: v } ),
					} ),
					el( ToggleControl, { label: __( 'Highlight the section in view', T ), checked: a.highlightActive, onChange: ( v ) => setAttributes( { highlightActive: v } ) } ),
					el( RangeControl, {
						label: __( 'Scroll offset (px)', T ),
						help: __( 'Space kept above a heading after jumping to it — set to your sticky header height.', T ),
						value: a.scrollOffset,
						min: 0,
						max: 300,
						onChange: ( v ) => setAttributes( { scrollOffset: v ?? 80 } ),
					} )
				)
			),
			el( 'nav', blockProps,
				el( RichText, {
					tagName: 'div',
					className: 'ct-toc__title',
					value: a.title,
					onChange: ( v ) => setAttributes( { title: v } ),
					placeholder: __( 'Table of Contents', T ),
					allowedFormats: [],
				} ),
				// Selected: show every candidate with an inline checkbox. Otherwise: the TOC as visitors see it.
				( isSelected ? candidates : shown ).length
					? el( 'ol', { className: 'ct-toc__list ct-toc__list--preview' },
						( isSelected ? candidates : shown ).map( ( h ) => {
							const on = isIncluded( h );
							return el( 'li', {
								key: h.clientId,
								className: 'ct-toc__item' + ( on ? '' : ' is-off' ),
								style: { marginLeft: ( h.level - min ) * 18 + 'px' },
							},
							isSelected && el( 'input', {
								type: 'checkbox',
								className: 'ct-toc__pick',
								checked: on,
								'aria-label': h.text,
								onChange: ( e ) => setIncluded( [ h ], e.target.checked ),
							} ),
							el( 'span', {
								className: 'ct-toc__link',
								title: __( 'Go to heading', T ),
								onDoubleClick: () => selectBlock( h.clientId ),
							}, h.text ) );
						} )
					)
					: el( 'p', { className: 'ct-toc__preview-empty' }, manual
						? __( 'Select headings in the sidebar (or click this block) to build the table of contents.', T )
						: __( 'Add headings to this page — they appear here automatically and get anchor links on the live site.', T ) )
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/table-of-contents', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
