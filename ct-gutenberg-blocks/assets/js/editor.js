/**
 * Chetaru Blocks — shared editor helpers (no build step; uses wp.* globals).
 * Exposed as window.ctGB for the individual block scripts.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const Fragment = wp.element.Fragment;
	const { __ } = wp.i18n;
	const { Button, BaseControl, PanelBody, RangeControl, SelectControl, ToggleControl } = wp.components;
	const { MediaUpload, MediaUploadCheck, PanelColorSettings } = wp.blockEditor;
	const T = 'ct-gutenberg-blocks';
	const icons = window.ctGBIcons || {};

	function svg( name, size ) {
		if ( ! icons[ name ] ) {
			return '';
		}
		size = size || 24;
		return (
			'<svg xmlns="http://www.w3.org/2000/svg" width="' + size + '" height="' + size +
			'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">' +
			icons[ name ] + '</svg>'
		);
	}

	/** Inline icon from the plugin icon set (trusted, plugin-owned markup). */
	function Icon( props ) {
		const markup = svg( props.name, props.size );
		if ( ! markup ) {
			return null;
		}
		return el( 'span', {
			className: props.className || 'ct-gb-icon',
			'aria-hidden': 'true',
			// qa-ignore: markup is the plugin's own SVG, looked up by key (never user input).
			dangerouslySetInnerHTML: { __html: markup },
		} );
	}

	function IconPicker( props ) {
		return el(
			BaseControl,
			{ label: props.label || __( 'Icon', T ), id: 'ct-gb-icon-picker' },
			el(
				'div',
				{ className: 'ct-gb-icon-picker' },
				props.allowNone && el( Button, {
					isPressed: ! props.value,
					onClick: () => props.onChange( '' ),
					label: __( 'No icon', T ),
					showTooltip: true,
				}, '∅' ),
				Object.keys( icons ).map( ( name ) =>
					el( Button, {
						key: name,
						isPressed: props.value === name,
						onClick: () => props.onChange( name ),
						label: name,
						showTooltip: true,
					}, el( Icon, { name, size: 20 } ) )
				)
			)
		);
	}

	function ImageControl( props ) {
		return el(
			MediaUploadCheck,
			null,
			el(
				BaseControl,
				{ label: props.label || __( 'Image', T ), id: 'ct-gb-image-control' },
				el( MediaUpload, {
					onSelect: props.onSelect,
					allowedTypes: [ 'image' ],
					value: props.imageId,
					render: ( { open } ) =>
						el(
							'div',
							{ className: 'ct-gb-image-control' },
							props.imageUrl && el( 'img', { src: props.imageUrl, alt: '', onClick: open } ),
							el( 'div', { className: 'ct-gb-image-control__actions' },
								el( Button, { variant: 'secondary', onClick: open }, props.imageUrl ? __( 'Replace', T ) : __( 'Select image', T ) ),
								props.imageUrl && el( Button, { variant: 'link', isDestructive: true, onClick: props.onRemove }, __( 'Remove', T ) )
							)
						),
				} )
			)
		);
	}

	/** Inline style for background image + overlay (mirrors chetaru_gb_background()). */
	function backgroundStyle( a ) {
		const style = {};
		if ( a.bgImageUrl ) {
			style.backgroundImage = 'url("' + a.bgImageUrl + '")';
			style.backgroundPosition = a.bgPosition || 'center center';
		}
		if ( a.overlayColor ) {
			style[ '--ct-overlay-color' ] = a.overlayColor;
			style[ '--ct-overlay-opacity' ] = String( ( a.overlayOpacity ?? 50 ) / 100 );
		}
		return style;
	}

	function backgroundClasses( a ) {
		return [
			a.bgImageUrl ? 'ct-has-bg' : '',
			a.bgImageUrl && a.bgFixed ? 'is-fixed' : '',
			a.overlayColor ? 'ct-has-overlay' : '',
		].filter( Boolean ).join( ' ' );
	}

	function BackgroundPanel( { attributes: a, setAttributes } ) {
		return el(
			Fragment,
			null,
			el(
				PanelBody,
				{ title: __( 'Background image', T ), initialOpen: !! a.bgImageUrl },
				el( ImageControl, {
					label: __( 'Background image', T ),
					imageId: a.bgImageId,
					imageUrl: a.bgImageUrl,
					onSelect: ( m ) => setAttributes( { bgImageId: m.id, bgImageUrl: m.url } ),
					onRemove: () => setAttributes( { bgImageId: 0, bgImageUrl: '' } ),
				} ),
				a.bgImageUrl && el( SelectControl, {
					label: __( 'Position', T ),
					value: a.bgPosition,
					options: [
						{ label: __( 'Center', T ), value: 'center center' },
						{ label: __( 'Top', T ), value: 'center top' },
						{ label: __( 'Bottom', T ), value: 'center bottom' },
						{ label: __( 'Left', T ), value: 'left center' },
						{ label: __( 'Right', T ), value: 'right center' },
					],
					onChange: ( v ) => setAttributes( { bgPosition: v } ),
				} ),
				a.bgImageUrl && el( ToggleControl, {
					label: __( 'Fixed background (parallax)', T ),
					checked: !! a.bgFixed,
					onChange: ( v ) => setAttributes( { bgFixed: v } ),
				} )
			),
			el( PanelColorSettings, {
				title: __( 'Overlay', T ),
				initialOpen: false,
				colorSettings: [ {
					label: __( 'Overlay colour', T ),
					value: a.overlayColor,
					onChange: ( v ) => setAttributes( { overlayColor: v || '' } ),
				} ],
			},
			a.overlayColor && el( RangeControl, {
				label: __( 'Overlay opacity (%)', T ),
				value: a.overlayOpacity,
				min: 0,
				max: 100,
				onChange: ( v ) => setAttributes( { overlayOpacity: v } ),
			} ) )
		);
	}

	/** Plain text from a RichText value (string or RichTextData), without executing markup. */
	function plainText( html ) {
		const doc = new window.DOMParser().parseFromString( String( html || '' ), 'text/html' );
		return ( doc.body.textContent || '' ).trim();
	}

	window.ctGB = {
		el,
		T,
		icons,
		svg,
		Icon,
		IconPicker,
		ImageControl,
		BackgroundPanel,
		backgroundStyle,
		backgroundClasses,
		plainText,
	};
} )( window.wp );
