<?php
/**
 * Outputs a placeholder that chetaru_gb_toc_fill() (the_content, priority 20) replaces with
 * the heading list once the whole page content has rendered. If the TOC is placed outside
 * post content (e.g. a template part), view.js builds the list from the DOM instead.
 *
 * Layout "sidebar" wraps the TOC and the block's inner blocks:
 *   <div class="toc-wrapper ct-toc-layout">
 *     <div class="left ct-toc-layout__sidebar"><nav class="ct-toc">…</nav></div>
 *     <div class="right ct-toc-layout__content">…inner blocks…</div>
 *   </div>
 *
 * @var array  $attributes
 * @var string $content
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
$offset  = max( 0, min( 300, (int) ( $a['scrollOffset'] ?? 80 ) ) );
$layout  = chetaru_gb_choice( $a['layout'] ?? 'none', array( 'none', 'sidebar' ), 'none' );
$label   = '' !== $title ? $title : __( 'Table of contents', 'ct-gutenberg-blocks' );

$classes = array( 'ct-gb', 'ct-toc' );
if ( ! empty( $a['numbered'] ) ) {
	$classes[] = 'is-numbered';
}
if ( ! empty( $a['sticky'] ) ) {
	$classes[] = 'is-sticky';
}

$extra = array(
	'aria-label'  => $label,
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

if ( ! empty( $a['collapsible'] ) ) {
	$inner = sprintf(
		'<details class="ct-toc__details"%1$s><summary class="ct-toc__title">%2$s</summary>%3$s</details>',
		empty( $a['startCollapsed'] ) ? ' open' : '',
		esc_html( $label ),
		$marker
	);
} else {
	$inner = ( '' !== $title ? '<div class="ct-toc__title">' . esc_html( $title ) . '</div>' : '' ) . $marker;
}

if ( 'sidebar' !== $layout ) {
	echo '<nav ' . chetaru_gb_wrapper( $classes, $style, $extra ) . '>' . $inner . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wrapper attributes are escaped by core, $inner is escaped above.
	return;
}

// Sidebar layout: block supports (colour, spacing, align, Advanced → CSS class) go on the outer wrapper.
// It has no .ct-gb class, so the plugin's fonts/colours don't leak into the page content.
$width        = max( 160, min( 600, (int) ( $a['sidebarWidth'] ?? 280 ) ) );
// Sticky: the whole .left column sticks (not just the nav), so theme rules on the nav can't break it.
$layout_style = chetaru_gb_join_styles( '--ct-toc-sidebar-width:' . $width . 'px', '--ct-toc-offset:' . $offset . 'px' );

$nav_attrs = '';
foreach ( array_merge( array( 'class' => implode( ' ', $classes ), 'style' => $style ), $extra ) as $name => $value ) {
	$nav_attrs .= ' ' . $name . '="' . esc_attr( $value ) . '"';
}

printf(
	'<div %1$s><div class="left ct-toc-layout__sidebar"><nav%2$s>%3$s</nav></div><div class="right ct-toc-layout__content">%4$s</div></div>',
	chetaru_gb_wrapper( array( 'toc-wrapper', 'ct-toc-layout', empty( $a['sticky'] ) ? '' : 'is-sticky' ), $layout_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by get_block_wrapper_attributes().
	$nav_attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each value escaped above; names are literals.
	$inner, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered inner blocks.
);
