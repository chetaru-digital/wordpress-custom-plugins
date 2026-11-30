( function ( wp ) {
	const { el, T, Icon, ImageControl } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useBlockProps, InspectorControls, RichText, BlockControls, AlignmentToolbar, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, Button } = wp.components;

	const SOCIALS = [
		{ key: 'linkedin', icon: 'linkedin', label: 'LinkedIn' },
		{ key: 'xSocial', icon: 'x-social', label: 'X (Twitter)' },
		{ key: 'facebook', icon: 'facebook', label: 'Facebook' },
		{ key: 'instagram', icon: 'instagram', label: 'Instagram' },
		{ key: 'youtube', icon: 'youtube', label: 'YouTube' },
		{ key: 'website', icon: 'globe', label: 'Website' },
		{ key: 'email', icon: 'mail', label: 'Email' },
	];

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps( { className: 'ct-gb ct-team has-text-align-' + a.textAlign + ' is-image-' + a.imageShape } );
		const onSelect = ( m ) => setAttributes( { imageId: m.id, imageUrl: ( m.sizes && m.sizes.medium_large ? m.sizes.medium_large.url : m.url ) } );

		return el(
			Fragment,
			null,
			el( BlockControls, null, el( AlignmentToolbar, { value: a.textAlign, onChange: ( v ) => setAttributes( { textAlign: v || 'center' } ) } ) ),
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Photo', T ) },
					el( ImageControl, {
						imageId: a.imageId,
						imageUrl: a.imageUrl,
						onSelect,
						onRemove: () => setAttributes( { imageId: 0, imageUrl: '' } ),
					} ),
					el( SelectControl, {
						label: __( 'Shape', T ),
						value: a.imageShape,
						options: [
							{ label: __( 'Rounded', T ), value: 'rounded' },
							{ label: __( 'Circle', T ), value: 'circle' },
							{ label: __( 'Square', T ), value: 'square' },
						],
						onChange: ( v ) => setAttributes( { imageShape: v } ),
					} )
				),
				el( PanelBody, { title: __( 'Social links', T ) },
					SOCIALS.map( ( s ) => el( TextControl, {
						key: s.key,
						label: s.label,
						type: s.key === 'email' ? 'email' : 'url',
						value: a[ s.key ],
						onChange: ( v ) => setAttributes( { [ s.key ]: v } ),
					} ) )
				)
			),
			el( 'div', blockProps,
				el( MediaUploadCheck, { fallback: null },
					el( MediaUpload, {
						onSelect,
						allowedTypes: [ 'image' ],
						value: a.imageId,
						render: ( { open } ) => a.imageUrl
							? el( 'img', { className: 'ct-team__photo', src: a.imageUrl, alt: '', onClick: open } )
							: el( Button, { className: 'ct-team__photo ct-team__photo--empty', onClick: open, variant: 'secondary' }, __( 'Add photo', T ) ),
					} )
				),
				el( 'div', { className: 'ct-team__body' },
					el( RichText, { tagName: 'h3', className: 'ct-team__name ct-gb-heading', value: a.name, onChange: ( v ) => setAttributes( { name: v } ), placeholder: __( 'Full name', T ), allowedFormats: [] } ),
					el( RichText, { tagName: 'p', className: 'ct-team__role', value: a.role, onChange: ( v ) => setAttributes( { role: v } ), placeholder: __( 'Job title', T ), allowedFormats: [] } ),
					el( RichText, { tagName: 'p', className: 'ct-team__bio', value: a.bio, onChange: ( v ) => setAttributes( { bio: v } ), placeholder: __( 'Short bio (optional)', T ) } ),
					el( 'ul', { className: 'ct-team__social' },
						SOCIALS.filter( ( s ) => a[ s.key ] ).map( ( s ) => el( 'li', { key: s.key }, el( 'span', null, el( Icon, { name: s.icon, size: 18 } ) ) ) )
					)
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/team-member', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
