( function ( wp ) {
	const { el, T, plainText } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useSelect, useDispatch } = wp.data;
	const { useBlockProps, useInnerBlocksProps, InnerBlocks, InspectorControls, RichText } = wp.blockEditor;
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

	function Edit( { attributes: a, setAttributes, isSelected, clientId } ) {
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

		const sidebar = a.layout === 'sidebar';
		const tocClass = 'ct-gb ct-toc' + ( a.numbered ? ' is-numbered' : '' );
		const width = Math.max( 160, Math.min( 600, a.sidebarWidth || 280 ) );
		// Sidebar layout: block supports go on the outer .toc-wrapper (as on the front end).
		const blockProps = useBlockProps( sidebar
			? { className: 'toc-wrapper ct-toc-layout' + ( a.sticky ? ' is-sticky' : '' ), style: { '--ct-toc-sidebar-width': width + 'px', '--ct-toc-offset': a.scrollOffset + 'px' } }
			: { className: tocClass } );
		// Inner blocks = the right-hand content. Only seeded with a template in sidebar layout.
		const innerProps = useInnerBlocksProps( { className: 'right ct-toc-layout__content' }, {
			template: sidebar ? [ [ 'core/paragraph', { placeholder: __( 'Page content goes here…', T ) } ] ] : undefined,
		} );
		const innerCount = useSelect( ( select ) => select( 'core/block-editor' ).getBlockCount( clientId ), [ clientId ] );

		const navInner = [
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
		];

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Layout', T ) },
					el( ToggleControl, {
						label: __( 'Sidebar + content layout', T ),
						help: sidebar
							? __( 'TOC in a left column, page content in the right column (stacks on mobile).', T )
							: ( innerCount
								? __( 'Off: the right-hand content blocks are kept but hidden on the site. Turn on to show them again.', T )
								: __( 'Wraps the TOC in a left sidebar and adds a right column for the page content.', T ) ),
						checked: sidebar,
						onChange: ( v ) => setAttributes( v ? { layout: 'sidebar', sticky: true } : { layout: 'none' } ),
					} ),
					sidebar && el( RangeControl, {
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
						label: __( 'Sidebar width (px)', T ),
						value: width,
						min: 160,
						max: 600,
						onChange: ( v ) => setAttributes( { sidebarWidth: v ?? 280 } ),
					} )
				),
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
			sidebar
				? el( 'div', blockProps,
					el( 'div', { className: 'left ct-toc-layout__sidebar' }, el( 'nav', { className: tocClass }, ...navInner ) ),
					el( 'div', innerProps )
				)
				: el( 'nav', blockProps, ...navInner )
		);
	}

	wp.blocks.registerBlockType( 'chetaru/table-of-contents', {
		edit: Edit,
		// Dynamic block; only the inner (right-hand content) blocks are saved.
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
