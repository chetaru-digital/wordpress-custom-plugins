( function ( wp ) {
	const { el, T, BackgroundPanel, backgroundStyle, backgroundClasses } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks, BlockControls, AlignmentToolbar } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;

	const TEMPLATE = [
		[ 'core/heading', { level: 2, placeholder: __( 'Ready to get started?', T ) } ],
		[ 'core/paragraph', { placeholder: __( 'Tell visitors what happens when they click.', T ) } ],
		[ 'chetaru/buttons', { justify: 'center' }, [
			[ 'chetaru/button', { text: __( 'Contact us', T ), variant: 'light' } ],
		] ],
	];

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: [ 'ct-gb ct-cta', 'ct-cta--' + a.layout, 'has-text-align-' + a.textAlign, backgroundClasses( a ) ].join( ' ' ),
			style: backgroundStyle( a ),
		} );
		const innerProps = useInnerBlocksProps( { className: 'ct-cta__inner' }, { template: TEMPLATE } );

		return el(
			Fragment,
			null,
			a.layout === 'stacked' && el( BlockControls, null, el( AlignmentToolbar, {
				value: a.textAlign,
				onChange: ( v ) => setAttributes( { textAlign: v || 'center' } ),
			} ) ),
			el(
				InspectorControls,
				null,
				el( PanelBody, { title: __( 'Layout', T ) },
					el( SelectControl, {
						label: __( 'Layout', T ),
						help: __( 'Inline: text on the left, buttons on the right (stacks on mobile).', T ),
						value: a.layout,
						options: [
							{ label: __( 'Stacked', T ), value: 'stacked' },
							{ label: __( 'Inline', T ), value: 'inline' },
						],
						onChange: ( v ) => setAttributes( { layout: v } ),
					} )
				),
				el( BackgroundPanel, { attributes: a, setAttributes } )
			),
			el( 'div', blockProps, el( 'div', innerProps ) )
		);
	}

	wp.blocks.registerBlockType( 'chetaru/cta', {
		edit: Edit,
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
