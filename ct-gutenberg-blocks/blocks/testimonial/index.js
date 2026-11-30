( function ( wp ) {
	const { el, T, Icon, ImageControl } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, InspectorControls, RichText, BlockControls, AlignmentToolbar } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl } = wp.components;

	function Stars( { rating } ) {
		if ( ! rating ) {
			return null;
		}
		const stars = [];
		for ( let i = 1; i <= 5; i++ ) {
			stars.push( el( Icon, { key: i, name: 'star', size: 18, className: 'ct-gb-icon' + ( i <= rating ? ' is-filled' : '' ) } ) );
		}
		return el( 'div', { className: 'ct-testimonial__rating' }, stars );
	}

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( {
			className: 'ct-gb ct-testimonial ct-testimonial--' + a.cardStyle + ' has-text-align-' + a.textAlign,
		} );

		return el(
			Fragment,
			null,
			el( BlockControls, null, el( AlignmentToolbar, { value: a.textAlign, onChange: ( v ) => setAttributes( { textAlign: v || 'left' } ) } ) ),
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Testimonial', T ) },
					el( ImageControl, {
						label: __( 'Photo', T ),
						imageId: a.imageId,
						imageUrl: a.imageUrl,
						onSelect: ( m ) => setAttributes( { imageId: m.id, imageUrl: ( m.sizes && m.sizes.thumbnail ? m.sizes.thumbnail.url : m.url ) } ),
						onRemove: () => setAttributes( { imageId: 0, imageUrl: '' } ),
					} ),
					el( RangeControl, { label: __( 'Star rating', T ), help: __( '0 hides the stars.', T ), value: a.rating, min: 0, max: 5, onChange: ( v ) => setAttributes( { rating: v ?? 0 } ) } ),
					el( SelectControl, {
						label: __( 'Style', T ),
						value: a.cardStyle,
						options: [
							{ label: __( 'Card', T ), value: 'card' },
							{ label: __( 'Plain', T ), value: 'plain' },
						],
						onChange: ( v ) => setAttributes( { cardStyle: v } ),
					} )
				)
			),
			el( 'figure', blockProps,
				el( Stars, { rating: a.rating } ),
				el( 'blockquote', { className: 'ct-testimonial__quote' },
					el( RichText, {
						tagName: 'p',
						value: a.quote,
						onChange: ( v ) => setAttributes( { quote: v } ),
						placeholder: __( '“This is the best decision we made this year.”', T ),
					} )
				),
				el( 'figcaption', { className: 'ct-testimonial__author' },
					a.imageUrl && el( 'img', { className: 'ct-testimonial__avatar', src: a.imageUrl, alt: '' } ),
					el( 'span', { className: 'ct-testimonial__meta' },
						el( RichText, { tagName: 'span', className: 'ct-testimonial__name', value: a.name, onChange: ( v ) => setAttributes( { name: v } ), placeholder: __( 'Name', T ), allowedFormats: [] } ),
						el( RichText, { tagName: 'span', className: 'ct-testimonial__role', value: a.role, onChange: ( v ) => setAttributes( { role: v } ), placeholder: __( 'Role, Company', T ), allowedFormats: [] } )
					)
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/testimonial', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
