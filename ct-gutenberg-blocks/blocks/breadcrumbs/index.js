( function ( wp ) {
	const { el, T } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment } = wp.element;
	const { useSelect } = wp.data;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, ToggleControl, TextControl, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	function Edit( { attributes: a, setAttributes } ) {
		const blockProps = useBlockProps();
		const postId = useSelect( ( select ) => ( select( 'core/editor' ) ? select( 'core/editor' ).getCurrentPostId() : 0 ), [] );

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Breadcrumbs', T ) },
					el( TextControl, { label: __( 'Home label', T ), value: a.homeLabel, onChange: ( v ) => setAttributes( { homeLabel: v } ) } ),
					el( TextControl, { label: __( 'Separator', T ), help: __( 'e.g. › / » • |', T ), value: a.separator, onChange: ( v ) => setAttributes( { separator: v } ) } ),
					el( ToggleControl, { label: __( 'Show current page', T ), checked: a.showCurrent, onChange: ( v ) => setAttributes( { showCurrent: v } ) } ),
					el( ToggleControl, {
						label: __( 'BreadcrumbList schema (JSON-LD)', T ),
						help: __( 'Turn off if Yoast / Rank Math already outputs breadcrumb schema.', T ),
						checked: a.schema,
						onChange: ( v ) => setAttributes( { schema: v } ),
					} )
				)
			),
			el( 'div', blockProps,
				el( Disabled, null,
					el( ServerSideRender, {
						block: 'chetaru/breadcrumbs',
						attributes: a,
						urlQueryArgs: postId ? { post_id: postId } : {},
					} )
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/breadcrumbs', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp );
