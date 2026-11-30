( function ( wp ) {
	const { el, T, Icon, IconPicker } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, InspectorControls, RichText, URLInput, PanelColorSettings, BlockControls, AlignmentToolbar } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl, TextControl, BaseControl } = wp.components;

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: [ 'ct-gb ct-icon-box', 'ct-icon-box--' + a.layout, 'ct-icon-box--' + a.cardStyle, 'has-text-align-' + a.textAlign ].join( ' ' ),
			style: {
				'--ct-icon-size': a.iconSize + 'px',
				'--ct-icon-color': a.iconColor || undefined,
				'--ct-icon-bg': a.iconBackground || undefined,
			},
		} );

		return el(
			Fragment,
			null,
			el( BlockControls, null, el( AlignmentToolbar, { value: a.textAlign, onChange: ( v ) => setAttributes( { textAlign: v || 'left' } ) } ) ),
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Icon', T ) },
					el( IconPicker, { value: a.icon, allowNone: true, onChange: ( v ) => setAttributes( { icon: v } ) } ),
					el( RangeControl, { label: __( 'Icon size (px)', T ), value: a.iconSize, min: 16, max: 96, onChange: ( v ) => setAttributes( { iconSize: v ?? 28 } ) } ),
					el( SelectControl, {
						label: __( 'Icon shape', T ),
						value: a.iconShape,
						options: [
							{ label: __( 'Circle', T ), value: 'circle' },
							{ label: __( 'Rounded square', T ), value: 'square' },
							{ label: __( 'None', T ), value: 'none' },
						],
						onChange: ( v ) => setAttributes( { iconShape: v } ),
					} )
				),
				el( PanelColorSettings, {
					title: __( 'Icon colours', T ),
					initialOpen: false,
					colorSettings: [
						{ label: __( 'Icon', T ), value: a.iconColor, onChange: ( v ) => setAttributes( { iconColor: v || '' } ) },
						{ label: __( 'Icon background', T ), value: a.iconBackground, onChange: ( v ) => setAttributes( { iconBackground: v || '' } ) },
					],
				} ),
				el( PanelBody, { title: __( 'Layout', T ) },
					el( SelectControl, {
						label: __( 'Icon position', T ),
						value: a.layout,
						options: [
							{ label: __( 'Above text', T ), value: 'top' },
							{ label: __( 'Left of text', T ), value: 'left' },
						],
						onChange: ( v ) => setAttributes( { layout: v } ),
					} ),
					el( SelectControl, {
						label: __( 'Box style', T ),
						value: a.cardStyle,
						options: [
							{ label: __( 'Card (border + shadow)', T ), value: 'card' },
							{ label: __( 'Bordered', T ), value: 'bordered' },
							{ label: __( 'Plain', T ), value: 'plain' },
						],
						onChange: ( v ) => setAttributes( { cardStyle: v } ),
					} ),
					el( SelectControl, {
						label: __( 'Title tag', T ),
						value: a.titleTag,
						options: [ 'h2', 'h3', 'h4', 'h5', 'p' ].map( ( t ) => ( { label: t.toUpperCase(), value: t } ) ),
						onChange: ( v ) => setAttributes( { titleTag: v } ),
					} )
				),
				el( PanelBody, { title: __( 'Link', T ), initialOpen: false },
					el( BaseControl, { label: __( 'URL', T ), id: 'ct-gb-iconbox-url' },
						el( URLInput, { value: a.linkUrl, onChange: ( v ) => setAttributes( { linkUrl: v } ), __nextHasNoMarginBottom: true } )
					),
					el( TextControl, {
						label: __( 'Link text', T ),
						help: __( 'Empty = the whole box is clickable.', T ),
						value: a.linkText,
						onChange: ( v ) => setAttributes( { linkText: v } ),
					} )
				)
			),
			el( 'div', blockProps,
				a.icon && el( 'div', { className: 'ct-icon-box__icon is-shape-' + a.iconShape }, el( Icon, { name: a.icon, size: a.iconSize } ) ),
				el( 'div', { className: 'ct-icon-box__body' },
					el( RichText, {
						tagName: a.titleTag,
						className: 'ct-icon-box__title ct-gb-heading',
						value: a.title,
						onChange: ( v ) => setAttributes( { title: v } ),
						placeholder: __( 'Feature title', T ),
					} ),
					el( RichText, {
						tagName: 'p',
						className: 'ct-icon-box__text',
						value: a.text,
						onChange: ( v ) => setAttributes( { text: v } ),
						placeholder: __( 'Describe this feature in a sentence or two.', T ),
					} ),
					a.linkUrl && a.linkText && el( 'span', { className: 'ct-icon-box__link' }, a.linkText, ' →' )
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/icon-box', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
