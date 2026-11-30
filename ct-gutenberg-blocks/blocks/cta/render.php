<?php
/**
 * @var array  $attributes
 * @var string $content
 */
defined( 'ABSPATH' ) || exit;

$a      = $attributes;
$bg     = chetaru_gb_background( $a );
$layout = chetaru_gb_choice( $a['layout'] ?? 'stacked', array( 'stacked', 'inline' ), 'stacked' );
$align  = chetaru_gb_choice( $a['textAlign'] ?? 'center', array( 'left', 'center', 'right' ), 'center' );

$classes = array_merge( array( 'ct-gb', 'ct-cta', 'ct-cta--' . $layout, 'has-text-align-' . $align ), $bg['classes'] );

printf(
	'<div %1$s><div class="ct-cta__inner">%2$s</div></div>',
	chetaru_gb_wrapper( $classes, chetaru_gb_join_styles( $bg['style'] ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
