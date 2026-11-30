<?php
/**
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a        = $attributes;
$px       = function ( $v ) {
	return ( null === $v || '' === $v ) ? '' : max( 0, min( 1000, (int) $v ) ) . 'px';
};
$line     = chetaru_gb_choice( $a['lineStyle'] ?? 'none', array( 'none', 'solid', 'dashed', 'dotted', 'double' ), 'none' );
$align    = chetaru_gb_choice( $a['lineAlign'] ?? 'center', array( 'left', 'center', 'right' ), 'center' );
$has_line = 'none' !== $line;

$style = chetaru_gb_join_styles(
	chetaru_gb_style(
		array(
			'--ct-h'      => $px( $a['height'] ?? 40 ),
			'--ct-h-t'    => $px( $a['heightTablet'] ?? null ),
			'--ct-h-m'    => $px( $a['heightMobile'] ?? null ),
			'--ct-line-s' => $has_line ? $line : '',
			'--ct-line-w' => $has_line ? max( 5, min( 100, (int) ( $a['lineWidth'] ?? 100 ) ) ) . '%' : '',
			'--ct-line-t' => $has_line ? $px( max( 1, (int) ( $a['lineThickness'] ?? 1 ) ) ) : '',
			'--ct-line-c' => $has_line ? ( $a['lineColor'] ?? '' ) : '',
		)
	)
);

$classes = array( 'ct-gb', 'ct-divider', 'is-align-' . $align );
if ( $has_line ) {
	$classes[] = 'has-line';
}

printf(
	'<div %s aria-hidden="true">%s</div>',
	chetaru_gb_wrapper( $classes, $style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$has_line ? '<span class="ct-divider__line"></span>' : ''
);
