( function ( wp ) {
	const { el, T } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useSelect } = wp.data;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl, ToggleControl, TextControl, CheckboxControl, BaseControl, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps();
		const { postTypes, categories, postId } = useSelect( ( select ) => {
			const core = select( 'core' );
			const types = core.getPostTypes( { per_page: -1 } ) || [];
			return {
				postTypes: types.filter( ( t ) => t.viewable && t.slug !== 'attachment' ),
				categories: a.postType === 'post' ? core.getEntityRecords( 'taxonomy', 'category', { per_page: 100, hide_empty: true, _fields: 'id,name' } ) : null,
				postId: select( 'core/editor' ) ? select( 'core/editor' ).getCurrentPostId() : 0,
			};
		}, [ a.postType ] );

		const toggleCat = ( id, on ) => {
			const next = a.categories.filter( ( c ) => c !== id );
			if ( on ) {
				next.push( id );
			}
			setAttributes( { categories: next } );
		};

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Query', T ) },
					el( SelectControl, {
						label: __( 'Post type', T ),
						value: a.postType,
						options: ( postTypes.length ? postTypes : [ { slug: 'post', name: __( 'Posts', T ) } ] ).map( ( t ) => ( { label: t.name, value: t.slug } ) ),
						onChange: ( v ) => setAttributes( { postType: v, categories: [] } ),
					} ),
					a.postType === 'post' && categories && categories.length > 0 && el( BaseControl, { label: __( 'Categories (empty = all)', T ), id: 'ct-gb-post-grid-cats' },
						el( 'div', { className: 'ct-gb-checkbox-list' },
							categories.map( ( c ) => el( CheckboxControl, {
								key: c.id,
								label: c.name,
								checked: a.categories.indexOf( c.id ) !== -1,
								onChange: ( on ) => toggleCat( c.id, on ),
							} ) )
						)
					),
					el( RangeControl, { label: __( 'Number of items', T ), value: a.count, min: 1, max: 24, onChange: ( v ) => setAttributes( { count: v ?? 6 } ) } ),
					el( RangeControl, { label: __( 'Offset', T ), value: a.offset, min: 0, max: 20, onChange: ( v ) => setAttributes( { offset: v ?? 0 } ) } ),
					el( SelectControl, {
						label: __( 'Order by', T ),
						value: a.orderBy + '/' + a.order,
						options: [
							{ label: __( 'Newest first', T ), value: 'date/desc' },
							{ label: __( 'Oldest first', T ), value: 'date/asc' },
							{ label: __( 'Title A → Z', T ), value: 'title/asc' },
							{ label: __( 'Title Z → A', T ), value: 'title/desc' },
							{ label: __( 'Recently updated', T ), value: 'modified/desc' },
							{ label: __( 'Menu order', T ), value: 'menu_order/asc' },
							{ label: __( 'Random', T ), value: 'rand/desc' },
						],
						onChange: ( v ) => {
							const parts = v.split( '/' );
							setAttributes( { orderBy: parts[ 0 ], order: parts[ 1 ] } );
						},
					} ),
					el( ToggleControl, { label: __( 'Exclude the current post', T ), checked: a.excludeCurrent, onChange: ( v ) => setAttributes( { excludeCurrent: v } ) } )
				),
				el( PanelBody, { title: __( 'Display', T ) },
					el( RangeControl, { label: __( 'Columns', T ), value: a.columns, min: 1, max: 4, onChange: ( v ) => setAttributes( { columns: v ?? 3 } ) } ),
					el( ToggleControl, { label: __( 'Featured image', T ), checked: a.showImage, onChange: ( v ) => setAttributes( { showImage: v } ) } ),
					a.showImage && el( SelectControl, {
						label: __( 'Image ratio', T ),
						value: a.imageRatio,
						options: [
							{ label: '16:10', value: '16/10' },
							{ label: '16:9', value: '16/9' },
							{ label: '4:3', value: '4/3' },
							{ label: '1:1', value: '1/1' },
							{ label: __( 'Original', T ), value: 'auto' },
						],
						onChange: ( v ) => setAttributes( { imageRatio: v } ),
					} ),
					el( ToggleControl, { label: __( 'Date', T ), checked: a.showDate, onChange: ( v ) => setAttributes( { showDate: v } ) } ),
					a.postType === 'post' && el( ToggleControl, { label: __( 'Category', T ), checked: a.showCategory, onChange: ( v ) => setAttributes( { showCategory: v } ) } ),
					el( ToggleControl, { label: __( 'Excerpt', T ), checked: a.showExcerpt, onChange: ( v ) => setAttributes( { showExcerpt: v } ) } ),
					a.showExcerpt && el( RangeControl, { label: __( 'Excerpt length (words)', T ), value: a.excerptLength, min: 5, max: 60, onChange: ( v ) => setAttributes( { excerptLength: v ?? 20 } ) } ),
					el( ToggleControl, { label: __( 'Read more link', T ), checked: a.showReadMore, onChange: ( v ) => setAttributes( { showReadMore: v } ) } ),
					a.showReadMore && el( TextControl, { label: __( 'Read more text', T ), value: a.readMoreText, onChange: ( v ) => setAttributes( { readMoreText: v } ) } ),
					el( SelectControl, {
						label: __( 'Title tag', T ),
						value: a.titleTag,
						options: [ 'h2', 'h3', 'h4', 'p' ].map( ( t ) => ( { label: t.toUpperCase(), value: t } ) ),
						onChange: ( v ) => setAttributes( { titleTag: v } ),
					} )
				)
			),
			el( 'div', blockProps,
				el( Disabled, null,
					el( ServerSideRender, {
						block: 'chetaru/post-grid',
						attributes: a,
						urlQueryArgs: postId ? { post_id: postId } : {},
						EmptyResponsePlaceholder: () => el( 'p', { className: 'ct-gb-ssr-placeholder' }, __( 'No posts found for this query.', T ) ),
					} )
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/post-grid', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
