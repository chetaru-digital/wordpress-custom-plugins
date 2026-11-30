<?php
/**
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$home  = trim( (string) ( $a['homeLabel'] ?? '' ) );
$items = chetaru_gb_breadcrumb_trail( '' !== $home ? $home : __( 'Home', 'ct-gutenberg-blocks' ) );

if ( empty( $a['showCurrent'] ) && count( $items ) > 1 ) {
	array_pop( $items );
}
if ( ! $items ) {
	return;
}

$sep   = trim( wp_strip_all_tags( (string) ( $a['separator'] ?? '›' ) ) );
$last  = count( $items ) - 1;
$lis   = array();
$crumb = array();

foreach ( $items as $i => $item ) {
	$label = esc_html( wp_strip_all_tags( $item['label'] ) );
	if ( $i === $last ) {
		$inner = '<span aria-current="page">' . $label . '</span>';
	} elseif ( ! empty( $item['url'] ) ) {
		$inner = '<a href="' . esc_url( $item['url'] ) . '">' . $label . '</a>';
	} else {
		$inner = '<span>' . $label . '</span>';
	}
	if ( $i < $last && '' !== $sep ) {
		$inner .= '<span class="ct-breadcrumbs__sep" aria-hidden="true">' . esc_html( $sep ) . '</span>';
	}
	$lis[] = '<li class="ct-breadcrumbs__item">' . $inner . '</li>';

	$entry = array(
		'@type'    => 'ListItem',
		'position' => $i + 1,
		'name'     => wp_strip_all_tags( $item['label'] ),
	);
	if ( ! empty( $item['url'] ) ) {
		$entry['item'] = $item['url'];
	}
	$crumb[] = $entry;
}

printf(
	'<nav %1$s><ol class="ct-breadcrumbs__list">%2$s</ol></nav>',
	chetaru_gb_wrapper( array( 'ct-gb', 'ct-breadcrumbs' ), '', array( 'aria-label' => __( 'Breadcrumb', 'ct-gutenberg-blocks' ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	implode( '', $lis ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);

if ( ! empty( $a['schema'] ) && count( $crumb ) > 1 && ! chetaru_gb_is_editor_preview() ) {
	printf(
		'<script type="application/ld+json">%s</script>',
		wp_json_encode(
			array(
				'@context'        => 'https://schema.org',
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $crumb,
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		)
	);
}
