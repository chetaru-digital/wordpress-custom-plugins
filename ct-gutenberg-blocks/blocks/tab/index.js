( function ( wp ) {
	const { el, T } = window.ctGB;
	const { __ } = wp.i18n;
	const { useBlockProps, useInnerBlocksProps, InnerBlocks } = wp.blockEditor;

	function Edit() {
		const innerProps = useInnerBlocksProps(
			useBlockProps( { className: 'ct-tab' } ),
			{ template: [ [ 'core/paragraph', { placeholder: __( 'Tab content…', T ) } ] ] }
		);
		return el( 'div', innerProps );
	}

	wp.blocks.registerBlockType( 'chetaru/tab', {
		edit: Edit,
		save: () => el( InnerBlocks.Content ),
	} );
} )( window.wp );
