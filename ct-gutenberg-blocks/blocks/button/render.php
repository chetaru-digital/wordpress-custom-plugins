<?php
/**
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a    = $attributes;
$text = $a['text'] ?? '';
if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
	return;
}

$variant = chetaru_gb_choice( $a['variant'] ?? 'primary', array( 'primary', 'secondary', 'light', 'outline', 'link' ), 'primary' );
$size    = chetaru_gb_choice( $a['size'] ?? 'md', array( 'sm', 'md', 'lg' ), 'md' );
$icon    = chetaru_gb_icon( $a['icon'] ?? '', 18 );
$before  = 'before' === ( $a['iconPosition'] ?? 'after' );
$url     = $a['url'] ?? '';

$extra = array();
$tag   = 'span';
if ( $url ) {
	$tag           = 'a';
	$extra['href'] = esc_url( $url );
	$rel           = array();
	if ( ! empty( $a['opensInNewTab'] ) ) {
		$extra['target'] = '_blank';
		$rel[]           = 'noopener';
	}
	if ( ! empty( $a['noFollow'] ) ) {
		$rel[] = 'nofollow';
	}
	if ( $rel ) {
		$extra['rel'] = implode( ' ', $rel );
	}
}

printf(
	'<%1$s %2$s>%3$s<span class="ct-button__text">%4$s</span>%5$s</%1$s>',
	$tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'a' or 'span'.
	chetaru_gb_wrapper( array( 'ct-button', 'ct-button--' . $variant, 'ct-button--' . $size ), '', $extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$before ? $icon : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wp_kses( $text, array( 'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array(), 'br' => array() ) ),
	$before ? '' : $icon // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
