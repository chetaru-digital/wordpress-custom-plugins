( function ( wp ) {
	const { el, T, BackgroundPanel, backgroundStyle, backgroundClasses } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl, TextControl } = wp.components;

	function Edit( { attributes: a, setAttributes } ) {
		const cols = a.columns > 1 ? a.columns : 0;
		const style = Object.assign( backgroundStyle( a ), {
			minHeight: a.minHeight || undefined,
			'--ct-gap': a.gap || undefined,
			'--ct-content-width': a.contentWidth || undefined,
		} );
		const blockProps = useBlockProps( {
			className: [ 'ct-gb ct-section', 'is-valign-' + a.verticalAlign, cols ? 'has-columns has-cols-' + cols : '', backgroundClasses( a ) ].join( ' ' ),
			style,
		} );
		const innerProps = useInnerBlocksProps( { className: 'ct-section__inner' }, {} );

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Layout', T ) },
					el( TextControl, {
						label: __( 'Content max width', T ),
						help: __( 'e.g. 1200px, 80ch. Empty = full width.', T ),
						value: a.contentWidth,
						onChange: ( v ) => setAttributes( { contentWidth: v } ),
					} ),
					el( RangeControl, {
						label: __( 'Columns', T ),
						help: __( 'Places inner blocks in a responsive grid.', T ),
						value: a.columns,
						min: 1,
						max: 6,
						onChange: ( v ) => setAttributes( { columns: v || 1 } ),
					} ),
					a.columns > 1 && el( TextControl, {
						label: __( 'Column gap', T ),
						help: __( 'e.g. 24px, 2rem', T ),
						value: a.gap,
						onChange: ( v ) => setAttributes( { gap: v } ),
					} ),
					el( TextControl, {
						label: __( 'Minimum height', T ),
						help: __( 'e.g. 400px, 60vh', T ),
						value: a.minHeight,
						onChange: ( v ) => setAttributes( { minHeight: v } ),
					} ),
					el( SelectControl, {
						label: __( 'Vertical alignment', T ),
						value: a.verticalAlign,
						options: [
							{ label: __( 'Top', T ), value: 'top' },
							{ label: __( 'Center', T ), value: 'center' },
							{ label: __( 'Bottom', T ), value: 'bottom' },
						],
						onChange: ( v ) => setAttributes( { verticalAlign: v } ),
					} ),
					el( SelectControl, {
						label: __( 'HTML element', T ),
						value: a.tagName,
						options: [ 'section', 'div', 'article', 'aside', 'header', 'footer' ].map( ( t ) => ( { label: '<' + t + '>', value: t } ) ),
						onChange: ( v ) => setAttributes( { tagName: v } ),
					} )
				),
				el( BackgroundPanel, { attributes: a, setAttributes } )
			),
			el( 'div', blockProps, el( 'div', innerProps ) )
		);
	}

	wp.blocks.registerBlockType( 'chetaru/section', {
		edit: Edit,
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
