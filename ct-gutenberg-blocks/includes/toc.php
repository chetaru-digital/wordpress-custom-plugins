<?php
defined( 'ABSPATH' ) || exit;

/*
 * Table of Contents
 * -----------------
 * The TOC block renders a placeholder comment: <!--ct-toc-items:2,3:auto:BASE64-->
 * (levels : mode : base64 JSON of heading anchors — excluded in "auto", included in "manual").
 * After blocks and shortcodes have rendered, this the_content filter:
 *   1. gives every h2–h6 without an id a stable, unique slug id,
 *   2. replaces each placeholder with a nested list of the matching headings.
 * Because both steps read the final HTML, links and anchors always match —
 * whether headings come from core/heading, classic content or shortcodes.
 * Add the class "ct-toc-exclude" to a heading to leave it out.
 */

const CHETARU_GB_TOC_MARKER = '<!--ct-toc-items:';

function chetaru_gb_toc_fill( $content ) {
	if ( false === strpos( $content, CHETARU_GB_TOC_MARKER ) ) {
		return $content;
	}

	$used     = array();
	$headings = array();

	// Reserve ids that already exist in the content.
	if ( preg_match_all( '/\sid=(["\'])([^"\']+)\1/i', $content, $ids ) ) {
		foreach ( $ids[2] as $id ) {
			$used[ $id ] = true;
		}
	}

	$content = preg_replace_callback(
		'#<h([2-6])(\s[^>]*)?>(.*?)</h\1>#is',
		function ( $m ) use ( &$used, &$headings ) {
			$level = (int) $m[1];
			$attrs = isset( $m[2] ) ? $m[2] : '';
			$inner = $m[3];
			$text  = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $inner ) ) );

			if ( '' === $text || preg_match( '/class=(["\'])[^"\']*\bct-toc-exclude\b/i', $attrs ) ) {
				return $m[0];
			}

			if ( preg_match( '/\sid=(["\'])([^"\']+)\1/i', $attrs, $idm ) ) {
				$id = $idm[2];
			} else {
				$id     = chetaru_gb_toc_unique_id( $text, $used );
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			$headings[] = array(
				'level' => $level,
				'text'  => $text,
				'id'    => $id,
			);

			return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
		},
		$content
	);

	return preg_replace_callback(
		'#<!--ct-toc-items:([0-9,]+)(?::(auto|manual):([A-Za-z0-9+/=]*))?-->#',
		function ( $m ) use ( $headings ) {
			$levels  = array_map( 'intval', explode( ',', $m[1] ) );
			$mode    = ! empty( $m[2] ) ? $m[2] : 'auto';
			$anchors = array();
			if ( ! empty( $m[3] ) ) {
				$decoded = json_decode( (string) base64_decode( $m[3], true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- qa-ignore: decodes our own TOC anchor marker.
				$anchors = is_array( $decoded ) ? array_map( 'strval', $decoded ) : array();
			}

			$items = array_values(
				array_filter(
					$headings,
					function ( $h ) use ( $levels, $mode, $anchors ) {
						if ( 'manual' === $mode ) {
							// Only the ticked headings, any level H2–H6.
							return in_array( $h['id'], $anchors, true );
						}
						// Chosen levels, minus the unticked headings.
						return in_array( $h['level'], $levels, true ) && ! in_array( $h['id'], $anchors, true );
					}
				)
			);
			return chetaru_gb_toc_list( $items );
		},
		$content
	);
}

function chetaru_gb_toc_unique_id( $text, array &$used ) {
	$base = sanitize_title( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $base || is_numeric( $base[0] ) ) {
		$base = 'section-' . $base;
	}
	$base = rtrim( $base, '-' );

	$id = $base;
	$n  = 2;
	while ( isset( $used[ $id ] ) ) {
		$id = $base . '-' . $n++;
	}
	$used[ $id ] = true;
	return $id;
}

/**
 * Build a nested <ol> from a flat list of headings.
 */
function chetaru_gb_toc_list( array $items ) {
	if ( ! $items ) {
		return '';
	}

	$min     = min( array_column( $items, 'level' ) );
	$html    = '<ol class="ct-toc__list">';
	$current = 0;
	$open_li = false;

	foreach ( $items as $item ) {
		$depth = $item['level'] - $min;

		if ( $depth > $current ) {
			while ( $current < $depth ) {
				if ( ! $open_li ) {
					$html .= '<li class="ct-toc__item">';
				}
				$html   .= '<ol class="ct-toc__sublist">';
				$open_li = false;
				$current++;
			}
		} else {
			if ( $open_li ) {
				$html .= '</li>';
			}
			while ( $current > $depth ) {
				$html .= '</ol></li>';
				$current--;
			}
		}

		$html   .= sprintf( '<li class="ct-toc__item"><a class="ct-toc__link" href="#%s">%s</a>', esc_attr( $item['id'] ), esc_html( $item['text'] ) );
		$open_li = true;
	}

	if ( $open_li ) {
		$html .= '</li>';
	}
	while ( $current > 0 ) {
		$html .= '</ol></li>';
		$current--;
	}

	return $html . '</ol>';
}
