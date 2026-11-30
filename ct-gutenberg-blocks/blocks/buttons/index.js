( function ( wp ) {
	const { el, T } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks, BlockControls, JustifyContentControl } = wp.blockEditor;
	const { PanelBody, ToggleControl } = wp.components;

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: 'ct-gb ct-buttons is-justify-' + a.justify + ( a.stackOnMobile ? ' is-stack-mobile' : '' ),
		} );
		const innerProps = useInnerBlocksProps( blockProps, {
			allowedBlocks: [ 'chetaru/button' ],
			template: [ [ 'chetaru/button', {} ] ],
			orientation: 'horizontal',
		} );

		return el(
			Fragment,
			null,
			JustifyContentControl && el( BlockControls, { group: 'block' }, el( JustifyContentControl, {
				allowedControls: [ 'left', 'center', 'right', 'space-between' ],
				value: a.justify,
				onChange: ( v ) => setAttributes( { justify: v || 'left' } ),
			} ) ),
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Layout', T ) },
					el( ToggleControl, {
						label: __( 'Full-width stack on mobile', T ),
						checked: a.stackOnMobile,
						onChange: ( v ) => setAttributes( { stackOnMobile: v } ),
					} )
				)
			),
			el( 'div', innerProps )
		);
	}

	wp.blocks.registerBlockType( 'chetaru/buttons', {
		edit: Edit,
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
