( function ( wp ) {
	const { el, T, Icon } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, InspectorControls, RichText, URLInput, PlainText } = wp.blockEditor;
	const { PanelBody, ToggleControl, TextControl, BaseControl } = wp.components;

	function parseFeatures( text ) {
		return String( text || '' ).split( /\r?\n/ ).map( ( l ) => l.trim() ).filter( Boolean ).map( ( l ) => ( {
			excluded: l.charAt( 0 ) === '-',
			text: l.replace( /^[-+]\s*/, '' ),
		} ) );
	}

	function Edit( { attributes: a, setAttributes, isSelected } ) {
		const blockProps = useBlockProps( { className: 'ct-gb ct-pricing' + ( a.featured ? ' is-featured' : '' ) } );

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Plan', T ) },
					el( TextControl, { label: __( 'Currency symbol', T ), value: a.currency, onChange: ( v ) => setAttributes( { currency: v } ) } ),
					el( TextControl, { label: __( 'Period', T ), help: __( 'e.g. /month, /year, one-time', T ), value: a.period, onChange: ( v ) => setAttributes( { period: v } ) } ),
					el( ToggleControl, { label: __( 'Highlight this plan', T ), checked: a.featured, onChange: ( v ) => setAttributes( { featured: v } ) } ),
					a.featured && el( TextControl, { label: __( 'Badge text', T ), value: a.badge, onChange: ( v ) => setAttributes( { badge: v } ) } )
				),
				el( PanelBody, { title: __( 'Button', T ) },
					el( TextControl, { label: __( 'Button text', T ), value: a.buttonText, onChange: ( v ) => setAttributes( { buttonText: v } ) } ),
					el( BaseControl, { label: __( 'Button URL', T ), id: 'ct-gb-pricing-url' },
						el( URLInput, { value: a.buttonUrl, onChange: ( v ) => setAttributes( { buttonUrl: v } ), __nextHasNoMarginBottom: true } )
					)
				)
			),
			el( 'div', blockProps,
				a.featured && a.badge && el( 'span', { className: 'ct-pricing__badge' }, a.badge ),
				el( RichText, { tagName: 'h3', className: 'ct-pricing__title ct-gb-heading', value: a.title, onChange: ( v ) => setAttributes( { title: v } ), placeholder: __( 'Plan name', T ), allowedFormats: [] } ),
				el( RichText, { tagName: 'p', className: 'ct-pricing__desc', value: a.description, onChange: ( v ) => setAttributes( { description: v } ), placeholder: __( 'Who this plan is for', T ) } ),
				el( 'div', { className: 'ct-pricing__price' },
					el( 'span', { className: 'ct-pricing__currency' }, a.currency ),
					el( RichText, { tagName: 'span', className: 'ct-pricing__amount', value: a.price, onChange: ( v ) => setAttributes( { price: v } ), placeholder: '0', allowedFormats: [] } ),
					el( 'span', { className: 'ct-pricing__period' }, a.period )
				),
				isSelected
					? el( BaseControl, { label: __( 'Features — one per line, start with "-" for not included', T ), id: 'ct-gb-pricing-features' },
						el( PlainText, {
							className: 'ct-pricing__features-input',
							value: a.features,
							onChange: ( v ) => setAttributes( { features: v } ),
						} ) )
					: el( 'ul', { className: 'ct-pricing__features' },
						parseFeatures( a.features ).map( ( f, i ) =>
							el( 'li', { key: i, className: f.excluded ? 'is-excluded' : '' },
								el( Icon, { name: f.excluded ? 'x' : 'check', size: 18 } ),
								el( 'span', null, f.text )
							)
						)
					),
				a.buttonText && el( 'span', { className: 'ct-button ct-button--' + ( a.featured ? 'primary' : 'outline' ) + ' ct-button--md ct-pricing__button' }, a.buttonText )
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/pricing-card', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
