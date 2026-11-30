<?php
/**
 * Outputs a placeholder that chetaru_gb_toc_fill() (the_content, priority 20) replaces with
 * the heading list once the whole page content has rendered. If the TOC is placed outside
 * post content (e.g. a template part), view.js builds the list from the DOM instead.
 *
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a      = $attributes;
$levels = array_values( array_intersect( array( 2, 3, 4, 5, 6 ), array_map( 'intval', (array) ( $a['levels'] ?? array( 2, 3 ) ) ) ) );
if ( ! $levels ) {
	$levels = array( 2, 3 );
}
$mode    = chetaru_gb_choice( $a['mode'] ?? 'auto', array( 'auto', 'manual' ), 'auto' );
$anchors = array_values(
	array_filter(
		array_map( 'strval', (array) ( 'manual' === $mode ? ( $a['included'] ?? array() ) : ( $a['excluded'] ?? array() ) ) ),
		'strlen'
	)
);
$title   = trim( wp_strip_all_tags( (string) ( $a['title'] ?? '' ) ) );
$offset = max( 0, min( 300, (int) ( $a['scrollOffset'] ?? 80 ) ) );

$classes = array( 'ct-gb', 'ct-toc' );
if ( ! empty( $a['numbered'] ) ) {
	$classes[] = 'is-numbered';
}
if ( ! empty( $a['sticky'] ) ) {
	$classes[] = 'is-sticky';
}

$extra = array(
	'aria-label'  => '' !== $title ? $title : __( 'Table of contents', 'ct-gutenberg-blocks' ),
	'data-levels' => implode( ',', $levels ),
	'data-mode'   => $mode,
);
if ( $anchors ) {
	$extra['data-anchors'] = wp_json_encode( $anchors );
}
if ( ! empty( $a['highlightActive'] ) ) {
	$extra['data-highlight'] = '1';
}

// Anchor list is base64-encoded JSON so it can never break out of the HTML comment.
$marker = '<!--ct-toc-items:' . implode( ',', $levels ) . ':' . $mode . ':' . ( $anchors ? base64_encode( wp_json_encode( $anchors ) ) : '' ) . '-->'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- encodes heading anchors inside an HTML comment.
$style  = chetaru_gb_join_styles( '--ct-toc-offset:' . $offset . 'px' );

echo '<nav ' . chetaru_gb_wrapper( $classes, $style, $extra ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

if ( ! empty( $a['collapsible'] ) ) {
	printf(
		'<details class="ct-toc__details"%1$s><summary class="ct-toc__title">%2$s</summary>%3$s</details>',
		empty( $a['startCollapsed'] ) ? ' open' : '',
		esc_html( '' !== $title ? $title : __( 'Table of contents', 'ct-gutenberg-blocks' ) ),
		$marker // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
} else {
	if ( '' !== $title ) {
		echo '<div class="ct-toc__title">' . esc_html( $title ) . '</div>';
	}
	echo $marker; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

echo '</nav>';
