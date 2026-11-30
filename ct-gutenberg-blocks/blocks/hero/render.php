<?php
/**
 * @var array  $attributes
 * @var string $content
 */
defined( 'ABSPATH' ) || exit;

$a      = $attributes;
$bg     = chetaru_gb_background( $a );
$align  = chetaru_gb_choice( $a['textAlign'] ?? 'center', array( 'left', 'center', 'right' ), 'center' );
$valign = chetaru_gb_choice( $a['verticalAlign'] ?? 'center', array( 'top', 'center', 'bottom' ), 'center' );

$classes = array_merge( array( 'ct-gb', 'ct-hero', 'has-text-align-' . $align, 'is-valign-' . $valign ), $bg['classes'] );
$style   = chetaru_gb_join_styles(
	$bg['style'],
	chetaru_gb_style(
		array(
			'min-height'         => $a['minHeight'] ?? '',
			'--ct-content-width' => $a['contentWidth'] ?? '',
		)
	)
);

printf(
	'<section %1$s><div class="ct-hero__inner">%2$s</div></section>',
	chetaru_gb_wrapper( $classes, $style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
