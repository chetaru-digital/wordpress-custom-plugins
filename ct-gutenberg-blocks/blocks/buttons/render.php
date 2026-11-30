<?php
/**
 * @var array  $attributes
 * @var string $content
 */
defined( 'ABSPATH' ) || exit;

if ( '' === trim( $content ) ) {
	return;
}

$justify = chetaru_gb_choice( $attributes['justify'] ?? 'left', array( 'left', 'center', 'right', 'space-between' ), 'left' );
$classes = array( 'ct-gb', 'ct-buttons', 'is-justify-' . $justify );
if ( ! empty( $attributes['stackOnMobile'] ) ) {
	$classes[] = 'is-stack-mobile';
}

printf(
	'<div %1$s>%2$s</div>',
	chetaru_gb_wrapper( $classes ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
