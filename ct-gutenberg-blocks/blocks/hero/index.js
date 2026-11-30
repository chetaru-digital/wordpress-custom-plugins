( function ( wp ) {
	const { el, T, BackgroundPanel, backgroundStyle, backgroundClasses } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks, BlockControls, AlignmentToolbar } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl } = wp.components;

	const TEMPLATE = [
		[ 'core/heading', { level: 1, placeholder: __( 'Hero heading…', T ) } ],
		[ 'core/paragraph', { placeholder: __( 'A short supporting sentence that explains the value.', T ) } ],
		[ 'chetaru/buttons', { justify: 'center' }, [
			[ 'chetaru/button', { text: __( 'Get started', T ), variant: 'primary' } ],
			[ 'chetaru/button', { text: __( 'Learn more', T ), variant: 'outline' } ],
		] ],
	];

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: [ 'ct-gb ct-hero', 'has-text-align-' + a.textAlign, 'is-valign-' + a.verticalAlign, backgroundClasses( a ) ].join( ' ' ),
			style: Object.assign( backgroundStyle( a ), {
				minHeight: a.minHeight || undefined,
				'--ct-content-width': a.contentWidth || undefined,
			} ),
		} );
		const innerProps = useInnerBlocksProps( { className: 'ct-hero__inner' }, { template: TEMPLATE } );

		return el(
			Fragment,
			null,
			el( BlockControls, null, el( AlignmentToolbar, {
				value: a.textAlign,
				onChange: ( v ) => setAttributes( { textAlign: v || 'center' } ),
			} ) ),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Layout', T ) },
					el( TextControl, {
						label: __( 'Minimum height', T ),
						help: __( 'e.g. 70vh, 560px', T ),
						value: a.minHeight,
						onChange: ( v ) => setAttributes( { minHeight: v } ),
					} ),
					el( TextControl, {
						label: __( 'Content max width', T ),
						value: a.contentWidth,
						onChange: ( v ) => setAttributes( { contentWidth: v } ),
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
					} )
				),
				el( BackgroundPanel, { attributes: a, setAttributes } )
			),
			el( 'section', blockProps, el( 'div', innerProps ) )
		);
	}

	wp.blocks.registerBlockType( 'chetaru/hero', {
		edit: Edit,
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
