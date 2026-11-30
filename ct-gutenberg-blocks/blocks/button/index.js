( function ( wp ) {
	const { el, T, Icon, IconPicker } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, InspectorControls, RichText, URLInput } = wp.blockEditor;
	const { PanelBody, SelectControl, ToggleControl, BaseControl } = wp.components;

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: 'ct-button ct-button--' + a.variant + ' ct-button--' + a.size,
		} );
		const icon = a.icon ? el( Icon, { name: a.icon, size: 18 } ) : null;

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el( PanelBody, { title: __( 'Link', T ) },
					el( BaseControl, { label: __( 'URL', T ), id: 'ct-gb-button-url' },
						el( URLInput, {
							value: a.url,
							onChange: ( url ) => setAttributes( { url } ),
							className: 'ct-gb-url-input',
							__nextHasNoMarginBottom: true,
						} )
					),
					el( ToggleControl, {
						label: __( 'Open in new tab', T ),
						checked: a.opensInNewTab,
						onChange: ( v ) => setAttributes( { opensInNewTab: v } ),
					} ),
					el( ToggleControl, {
						label: __( 'Add rel="nofollow"', T ),
						checked: a.noFollow,
						onChange: ( v ) => setAttributes( { noFollow: v } ),
					} )
				),
				el( PanelBody, { title: __( 'Style', T ) },
					el( SelectControl, {
						label: __( 'Variant', T ),
						value: a.variant,
						options: [
							{ label: __( 'Primary', T ), value: 'primary' },
							{ label: __( 'Secondary (dark)', T ), value: 'secondary' },
							{ label: __( 'Light', T ), value: 'light' },
							{ label: __( 'Outline', T ), value: 'outline' },
							{ label: __( 'Text link', T ), value: 'link' },
						],
						onChange: ( v ) => setAttributes( { variant: v } ),
					} ),
					el( SelectControl, {
						label: __( 'Size', T ),
						value: a.size,
						options: [
							{ label: __( 'Small', T ), value: 'sm' },
							{ label: __( 'Medium', T ), value: 'md' },
							{ label: __( 'Large', T ), value: 'lg' },
						],
						onChange: ( v ) => setAttributes( { size: v } ),
					} ),
					el( IconPicker, { value: a.icon, allowNone: true, onChange: ( v ) => setAttributes( { icon: v } ) } ),
					a.icon && el( SelectControl, {
						label: __( 'Icon position', T ),
						value: a.iconPosition,
						options: [
							{ label: __( 'Before text', T ), value: 'before' },
							{ label: __( 'After text', T ), value: 'after' },
						],
						onChange: ( v ) => setAttributes( { iconPosition: v } ),
					} )
				)
			),
			el(
				'div',
				blockProps,
				a.iconPosition === 'before' && icon,
				el( RichText, {
					tagName: 'span',
					className: 'ct-button__text',
					value: a.text,
					onChange: ( v ) => setAttributes( { text: v } ),
					placeholder: __( 'Button text', T ),
					allowedFormats: [ 'core/bold', 'core/italic' ],
					withoutInteractiveFormatting: true,
				} ),
				a.iconPosition !== 'before' && icon
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/button', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
