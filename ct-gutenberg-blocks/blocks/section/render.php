<?php
/**
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */
defined( 'ABSPATH' ) || exit;

$a      = $attributes;
$bg     = chetaru_gb_background( $a );
$tag    = chetaru_gb_choice( $a['tagName'] ?? 'section', array( 'section', 'div', 'article', 'aside', 'header', 'footer' ), 'section' );
$cols   = max( 1, min( 6, (int) ( $a['columns'] ?? 1 ) ) );
$valign = chetaru_gb_choice( $a['verticalAlign'] ?? 'top', array( 'top', 'center', 'bottom' ), 'top' );

$classes = array_merge( array( 'ct-gb', 'ct-section', 'is-valign-' . $valign ), $bg['classes'] );
if ( $cols > 1 ) {
	$classes[] = 'has-columns';
	$classes[] = 'has-cols-' . $cols;
}

$style = chetaru_gb_join_styles(
	$bg['style'],
	chetaru_gb_style(
		array(
			'min-height'         => $a['minHeight'] ?? '',
			'--ct-gap'           => $cols > 1 ? ( $a['gap'] ?? '' ) : '',
			'--ct-content-width' => $a['contentWidth'] ?? '',
		)
	)
);

printf(
	'<%1$s %2$s><div class="ct-section__inner">%3$s</div></%1$s>',
	$tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- allow-listed above.
	chetaru_gb_wrapper( $classes, $style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
