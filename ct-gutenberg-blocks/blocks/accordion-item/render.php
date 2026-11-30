<?php
/**
 * @var array  $attributes
 * @var string $content
 */
defined( 'ABSPATH' ) || exit;

$title = $attributes['title'] ?? '';
$plain = trim( wp_strip_all_tags( $title ) );
if ( '' === $plain ) {
	return;
}

// Hand the Q&A to the parent accordion for FAQ schema.
$answer = wp_kses(
	$content,
	array(
		'a'      => array( 'href' => true ),
		'p'      => array(),
		'br'     => array(),
		'ul'     => array(),
		'ol'     => array(),
		'li'     => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'h3'     => array(),
		'h4'     => array(),
	)
);
chetaru_gb_faq_collect(
	array(
		'q' => $plain,
		'a' => trim( preg_replace( '/\s+/', ' ', $answer ) ),
	)
);

$extra = ! empty( $attributes['open'] ) ? array( 'open' => 'open' ) : array();

printf(
	'<details %1$s><summary class="ct-accordion__header"><span class="ct-accordion__title">%2$s</span><span class="ct-accordion__icon" aria-hidden="true"></span></summary><div class="ct-accordion__content">%3$s</div></details>',
	chetaru_gb_wrapper( array( 'ct-accordion__item' ), '', $extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wp_kses( $title, array( 'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array() ) ),
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
