( function ( wp ) {
	const { el, T } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, InspectorControls, PanelColorSettings } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl } = wp.components;

	function Edit( { attributes: a, setAttributes } ) {
		const hasLine = a.lineStyle !== 'none';
		const blockProps = useBlockProps( {
			className: 'ct-gb ct-divider is-align-' + a.lineAlign + ( hasLine ? ' has-line' : '' ),
			style: {
				'--ct-h': a.height + 'px',
				'--ct-line-w': a.lineWidth + '%',
				'--ct-line-t': a.lineThickness + 'px',
				'--ct-line-s': a.lineStyle,
				'--ct-line-c': a.lineColor || undefined,
			},
		} );

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Height', T ) },
					el( RangeControl, { label: __( 'Desktop (px)', T ), value: a.height, min: 0, max: 400, onChange: ( v ) => setAttributes( { height: v ?? 40 } ) } ),
					el( RangeControl, { label: __( 'Tablet (px)', T ), help: __( 'Below 1024px. Empty = desktop value.', T ), value: a.heightTablet, min: 0, max: 400, allowReset: true, onChange: ( v ) => setAttributes( { heightTablet: v } ) } ),
					el( RangeControl, { label: __( 'Mobile (px)', T ), help: __( 'Below 640px. Empty = tablet value.', T ), value: a.heightMobile, min: 0, max: 400, allowReset: true, onChange: ( v ) => setAttributes( { heightMobile: v } ) } )
				),
				el( PanelBody, { title: __( 'Divider line', T ) },
					el( SelectControl, {
						label: __( 'Line style', T ),
						value: a.lineStyle,
						options: [
							{ label: __( 'None (spacer only)', T ), value: 'none' },
							{ label: __( 'Solid', T ), value: 'solid' },
							{ label: __( 'Dashed', T ), value: 'dashed' },
							{ label: __( 'Dotted', T ), value: 'dotted' },
							{ label: __( 'Double', T ), value: 'double' },
						],
						onChange: ( v ) => setAttributes( { lineStyle: v } ),
					} ),
					hasLine && el( RangeControl, { label: __( 'Width (%)', T ), value: a.lineWidth, min: 5, max: 100, onChange: ( v ) => setAttributes( { lineWidth: v ?? 100 } ) } ),
					hasLine && el( RangeControl, { label: __( 'Thickness (px)', T ), value: a.lineThickness, min: 1, max: 12, onChange: ( v ) => setAttributes( { lineThickness: v ?? 1 } ) } ),
					hasLine && el( SelectControl, {
						label: __( 'Alignment', T ),
						value: a.lineAlign,
						options: [
							{ label: __( 'Left', T ), value: 'left' },
							{ label: __( 'Center', T ), value: 'center' },
							{ label: __( 'Right', T ), value: 'right' },
						],
						onChange: ( v ) => setAttributes( { lineAlign: v } ),
					} )
				),
				hasLine && el( PanelColorSettings, {
					title: __( 'Line colour', T ),
					initialOpen: false,
					colorSettings: [ { label: __( 'Line colour', T ), value: a.lineColor, onChange: ( v ) => setAttributes( { lineColor: v || '' } ) } ],
				} )
			),
			el( 'div', blockProps, el( 'span', { className: 'ct-divider__line' } ) )
		);
	}

	wp.blocks.registerBlockType( 'chetaru/divider', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
