( function ( wp ) {
	const { el, T } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks, RichText } = wp.blockEditor;
	const { PanelBody, ToggleControl } = wp.components;

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( { className: 'ct-accordion__item is-editor' } );
		const innerProps = useInnerBlocksProps(
			{ className: 'ct-accordion__content' },
			{ template: [ [ 'core/paragraph', { placeholder: __( 'Write the answer…', T ) } ] ] }
		);

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Item', T ) },
					el( ToggleControl, {
						label: __( 'Open by default', T ),
						checked: a.open,
						onChange: ( v ) => setAttributes( { open: v } ),
					} )
				)
			),
			el( 'div', blockProps,
				el( 'div', { className: 'ct-accordion__header' },
					el( RichText, {
						tagName: 'span',
						className: 'ct-accordion__title',
						value: a.title,
						onChange: ( v ) => setAttributes( { title: v } ),
						placeholder: __( 'Question or title…', T ),
						allowedFormats: [ 'core/bold', 'core/italic' ],
					} ),
					el( 'span', { className: 'ct-accordion__icon', 'aria-hidden': 'true' } )
				),
				el( 'div', innerProps )
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/accordion-item', {
		edit: Edit,
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
