<?php
defined( 'ABSPATH' ) || exit;

/**
 * Strip everything that cannot appear in a plain CSS length / colour / var() value.
 */
function chetaru_gb_css_value( $value ) {
	return trim( preg_replace( '/[^a-zA-Z0-9.%#(),\s\-]/', '', (string) $value ) );
}

/**
 * Build an inline style string from a property => value map, skipping empty values.
 */
function chetaru_gb_style( array $props ) {
	$out = array();
	foreach ( $props as $prop => $value ) {
		if ( null === $value || false === $value || '' === $value ) {
			continue;
		}
		$value = chetaru_gb_css_value( $value );
		if ( '' !== $value ) {
			$out[] = $prop . ':' . $value;
		}
	}
	return implode( ';', $out );
}

/**
 * Join style fragments with a trailing ';' — get_block_wrapper_attributes() appends
 * the block-support styles after ours with only a space between them.
 */
function chetaru_gb_join_styles( ...$parts ) {
	$parts = array_filter( array_map( function ( $p ) {
		return trim( (string) $p, " ;" );
	}, $parts ) );
	return $parts ? implode( ';', $parts ) . ';' : '';
}

/**
 * Wrapper attributes with our classes/styles merged into the block-support ones.
 */
function chetaru_gb_wrapper( array $classes, $style = '', array $extra = array() ) {
	$attrs = array_merge( $extra, array( 'class' => implode( ' ', array_filter( $classes ) ) ) );
	if ( '' !== $style ) {
		$attrs['style'] = $style;
	}
	return get_block_wrapper_attributes( $attrs );
}

/**
 * Return $value if it is one of $allowed, else $default.
 */
function chetaru_gb_choice( $value, array $allowed, $default ) {
	return in_array( $value, $allowed, true ) ? $value : $default;
}

/**
 * Safe CSS url() value for a background image.
 */
function chetaru_gb_css_url( $url ) {
	$url = esc_url_raw( $url );
	if ( '' === $url ) {
		return '';
	}
	return 'url(' . str_replace( array( '"', "'", '(', ')', ' ' ), array( '%22', '%27', '%28', '%29', '%20' ), $url ) . ')';
}

/**
 * Responsive image from an attachment ID, falling back to a plain URL.
 */
function chetaru_gb_image( $id, $url, $size = 'large', array $attr = array() ) {
	if ( $id ) {
		$img = wp_get_attachment_image( (int) $id, $size, false, $attr );
		if ( $img ) {
			return $img;
		}
	}
	if ( $url ) {
		return sprintf(
			'<img src="%s" alt="%s" class="%s" loading="lazy" decoding="async">',
			esc_url( $url ),
			esc_attr( isset( $attr['alt'] ) ? $attr['alt'] : '' ),
			esc_attr( isset( $attr['class'] ) ? $attr['class'] : '' )
		);
	}
	return '';
}

/**
 * Shared background (image + overlay) handling for Section, Hero and CTA.
 *
 * @return array{classes: string[], style: string}
 */
function chetaru_gb_background( array $a ) {
	$classes = array();
	$style   = array();

	$url = isset( $a['bgImageUrl'] ) ? $a['bgImageUrl'] : '';
	if ( $url ) {
		$classes[] = 'ct-has-bg';
		if ( ! empty( $a['bgFixed'] ) ) {
			$classes[] = 'is-fixed';
		}
		$style[] = 'background-image:' . chetaru_gb_css_url( $url );
		$pos     = chetaru_gb_choice(
			isset( $a['bgPosition'] ) ? $a['bgPosition'] : 'center center',
			array( 'center center', 'center top', 'center bottom', 'left center', 'right center' ),
			'center center'
		);
		$style[] = 'background-position:' . $pos;
	}

	if ( ! empty( $a['overlayColor'] ) ) {
		$classes[] = 'ct-has-overlay';
		$opacity   = isset( $a['overlayOpacity'] ) ? max( 0, min( 100, (int) $a['overlayOpacity'] ) ) : 50;
		$style[]   = chetaru_gb_style(
			array(
				'--ct-overlay-color'   => $a['overlayColor'],
				'--ct-overlay-opacity' => (string) ( $opacity / 100 ),
			)
		);
	}

	return array(
		'classes' => $classes,
		'style'   => implode( ';', array_filter( $style ) ),
	);
}

/**
 * Collector used by accordion items to hand FAQ data up to their parent accordion.
 * Call with an item to push; call with no argument to drain.
 */
function chetaru_gb_faq_collect( $item = null ) {
	static $items = array();
	if ( null === $item ) {
		$out   = $items;
		$items = array();
		return $out;
	}
	$items[] = $item;
	return null;
}

/**
 * Link attributes (href, target, rel) as an HTML attribute string.
 */
function chetaru_gb_link_attrs( $url, $new_tab = false ) {
	$out = ' href="' . esc_url( $url ) . '"';
	if ( $new_tab ) {
		$out .= ' target="_blank" rel="noopener noreferrer"';
	}
	return $out;
}

/**
 * True while the block is being rendered for the editor preview (ServerSideRender).
 */
function chetaru_gb_is_editor_preview() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST;
}
