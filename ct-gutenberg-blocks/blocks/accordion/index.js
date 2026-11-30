( function ( wp ) {
	const { el, T } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl } = wp.components;

	const TEMPLATE = [
		[ 'chetaru/accordion-item', { title: __( 'What is your first question?', T ) } ],
		[ 'chetaru/accordion-item', { title: __( 'What is your second question?', T ) } ],
		[ 'chetaru/accordion-item', { title: __( 'What is your third question?', T ) } ],
	];

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: 'ct-gb ct-accordion ct-accordion--icon-' + a.iconStyle + ' ct-accordion--' + a.itemStyle,
		} );
		const innerProps = useInnerBlocksProps( blockProps, {
			allowedBlocks: [ 'chetaru/accordion-item' ],
			template: TEMPLATE,
		} );

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Accordion', T ) },
					el( ToggleControl, {
						label: __( 'Output FAQ schema (JSON-LD)', T ),
						help: __( 'Adds FAQPage structured data for Google. Use only for genuine FAQs, once per page.', T ),
						checked: a.faqSchema,
						onChange: ( v ) => setAttributes( { faqSchema: v } ),
					} ),
					el( ToggleControl, {
						label: __( 'Allow several items open at once', T ),
						checked: a.allowMultiple,
						onChange: ( v ) => setAttributes( { allowMultiple: v } ),
					} ),
					el( SelectControl, {
						label: __( 'Icon', T ),
						value: a.iconStyle,
						options: [
							{ label: __( 'Chevron', T ), value: 'chevron' },
							{ label: __( 'Plus / minus', T ), value: 'plus' },
						],
						onChange: ( v ) => setAttributes( { iconStyle: v } ),
					} ),
					el( SelectControl, {
						label: __( 'Item style', T ),
						value: a.itemStyle,
						options: [
							{ label: __( 'Boxed', T ), value: 'boxed' },
							{ label: __( 'Divided (lines)', T ), value: 'divided' },
						],
						onChange: ( v ) => setAttributes( { itemStyle: v } ),
					} )
				)
			),
			el( 'div', innerProps )
		);
	}

	wp.blocks.registerBlockType( 'chetaru/accordion', {
		edit: Edit,
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
