( function ( wp ) {
	const { el, T, Icon, IconPicker } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, InspectorControls, RichText, BlockControls, AlignmentToolbar } = wp.blockEditor;
	const { PanelBody, RangeControl, TextControl, ToggleControl } = wp.components;

	function format( n, decimals, sep ) {
		return Number( n ).toLocaleString( undefined, {
			minimumFractionDigits: decimals,
			maximumFractionDigits: decimals,
			useGrouping: sep,
		} );
	}

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( { className: 'ct-gb ct-counter has-text-align-' + a.textAlign } );
		const num = ( key ) => ( v ) => setAttributes( { [ key ]: v === '' ? 0 : parseFloat( v ) } );

		return el(
			Fragment,
			null,
			el( BlockControls, null, el( AlignmentToolbar, { value: a.textAlign, onChange: ( v ) => setAttributes( { textAlign: v || 'center' } ) } ) ),
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Number', T ) },
					el( TextControl, { type: 'number', label: __( 'Start value', T ), value: a.start, onChange: num( 'start' ) } ),
					el( TextControl, { type: 'number', label: __( 'End value', T ), value: a.end, onChange: num( 'end' ) } ),
					el( RangeControl, { label: __( 'Decimals', T ), value: a.decimals, min: 0, max: 3, onChange: ( v ) => setAttributes( { decimals: v ?? 0 } ) } ),
					el( ToggleControl, { label: __( 'Thousands separator', T ), checked: a.separator, onChange: ( v ) => setAttributes( { separator: v } ) } ),
					el( TextControl, { label: __( 'Prefix', T ), help: __( 'e.g. $', T ), value: a.prefix, onChange: ( v ) => setAttributes( { prefix: v } ) } ),
					el( TextControl, { label: __( 'Suffix', T ), help: __( 'e.g. +, %, k', T ), value: a.suffix, onChange: ( v ) => setAttributes( { suffix: v } ) } ),
					el( RangeControl, { label: __( 'Animation duration (ms)', T ), value: a.duration, min: 300, max: 6000, step: 100, onChange: ( v ) => setAttributes( { duration: v ?? 2000 } ) } )
				),
				el( PanelBody, { title: __( 'Icon', T ), initialOpen: false },
					el( IconPicker, { value: a.icon, allowNone: true, onChange: ( v ) => setAttributes( { icon: v } ) } )
				)
			),
			el( 'div', blockProps,
				a.icon && el( Icon, { name: a.icon, size: 32, className: 'ct-gb-icon ct-counter__icon' } ),
				el( 'div', { className: 'ct-counter__number' },
					a.prefix && el( 'span', { className: 'ct-counter__affix' }, a.prefix ),
					el( 'span', { className: 'ct-counter__value' }, format( a.end, a.decimals, a.separator ) ),
					a.suffix && el( 'span', { className: 'ct-counter__affix' }, a.suffix )
				),
				el( RichText, {
					tagName: 'p',
					className: 'ct-counter__label',
					value: a.label,
					onChange: ( v ) => setAttributes( { label: v } ),
					placeholder: __( 'Happy clients', T ),
					allowedFormats: [ 'core/bold', 'core/italic' ],
				} )
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/counter', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
