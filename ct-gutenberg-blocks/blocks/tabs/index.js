( function ( wp ) {
	const { el, T } = window.ctGB;
	const { __ } = wp.i18n;
	const { Fragment, useState, useEffect } = wp.element;
	const { useSelect, useDispatch } = wp.data;
	const { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks, RichText } = wp.blockEditor;
	const { PanelBody, SelectControl, Button } = wp.components;

	const TEMPLATE = [
		[ 'chetaru/tab', { label: __( 'Tab 1', T ) } ],
		[ 'chetaru/tab', { label: __( 'Tab 2', T ) } ],
		[ 'chetaru/tab', { label: __( 'Tab 3', T ) } ],
	];

	function Edit( { attributes: a, setAttributes, clientId } ) {
		const { tabs, selectedIndex } = useSelect(
			( select ) => {
				const store = select( 'core/block-editor' );
				const blocks = store.getBlocks( clientId );
				const selected = store.getSelectedBlockClientId();
				let idx = -1;
				if ( selected ) {
					const parents = store.getBlockParents( selected );
					blocks.forEach( ( b, i ) => {
						if ( b.clientId === selected || parents.indexOf( b.clientId ) !== -1 ) {
							idx = i;
						}
					} );
				}
				return { tabs: blocks, selectedIndex: idx };
			},
			[ clientId ]
		);
		const { updateBlockAttributes, insertBlock } = useDispatch( 'core/block-editor' );
		const [ active, setActive ] = useState( 0 );

		// Follow the selection: selecting a block inside tab N shows tab N.
		useEffect( () => {
			if ( selectedIndex >= 0 ) {
				setActive( selectedIndex );
			}
		}, [ selectedIndex ] );

		const current = Math.min( active, Math.max( tabs.length - 1, 0 ) );
		const blockProps = useBlockProps( {
			className: 'ct-gb ct-tabs ct-tabs--' + a.tabStyle + ' is-nav-' + a.navAlign,
		} );
		const panelsProps = useInnerBlocksProps(
			{ className: 'ct-tabs__panels' },
			{ allowedBlocks: [ 'chetaru/tab' ], template: TEMPLATE, renderAppender: false }
		);

		// Hide inactive panels in the canvas.
		const css = '[data-block="' + clientId + '"] > .ct-tabs__panels > [data-type="chetaru/tab"]:not(:nth-child(' + ( current + 1 ) + ')){display:none}';

		return el(
			Fragment,
			null,
			el( InspectorControls, null,
				el( PanelBody, { title: __( 'Tabs', T ) },
					el( SelectControl, {
						label: __( 'Style', T ),
						value: a.tabStyle,
						options: [
							{ label: __( 'Underline', T ), value: 'underline' },
							{ label: __( 'Pills', T ), value: 'pills' },
							{ label: __( 'Boxed', T ), value: 'boxed' },
						],
						onChange: ( v ) => setAttributes( { tabStyle: v } ),
					} ),
					el( SelectControl, {
						label: __( 'Tab alignment', T ),
						value: a.navAlign,
						options: [
							{ label: __( 'Left', T ), value: 'left' },
							{ label: __( 'Center', T ), value: 'center' },
							{ label: __( 'Full width', T ), value: 'stretch' },
						],
						onChange: ( v ) => setAttributes( { navAlign: v } ),
					} )
				)
			),
			el( 'div', blockProps,
				el( 'style', null, css ),
				el( 'div', { className: 'ct-tabs__nav', role: 'tablist' },
					tabs.map( ( tab, i ) =>
						el( 'div', {
							key: tab.clientId,
							className: 'ct-tabs__tab' + ( i === current ? ' is-active' : '' ),
							onClick: () => setActive( i ),
						},
						el( RichText, {
							tagName: 'span',
							value: tab.attributes.label,
							onChange: ( v ) => updateBlockAttributes( tab.clientId, { label: v } ),
							placeholder: __( 'Tab label', T ),
							allowedFormats: [],
						} ) )
					),
					el( Button, {
						className: 'ct-tabs__add',
						icon: 'plus',
						label: __( 'Add tab', T ),
						showTooltip: true,
						onClick: () => {
							insertBlock( wp.blocks.createBlock( 'chetaru/tab', { label: __( 'New tab', T ) } ), tabs.length, clientId, false );
							setActive( tabs.length );
						},
					} )
				),
				el( 'div', panelsProps )
			)
		);
	}

	wp.blocks.registerBlockType( 'chetaru/tabs', {
		edit: Edit,
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
