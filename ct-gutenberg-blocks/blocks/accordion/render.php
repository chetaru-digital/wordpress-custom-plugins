<?php
/**
 * Inner accordion items render first and push their Q&A into chetaru_gb_faq_collect();
 * this parent drains the collector (always, so nothing leaks to the next accordion).
 *
 * @var array  $attributes
 * @var string $content
 */
defined( 'ABSPATH' ) || exit;

$a    = $attributes;
$faqs = chetaru_gb_faq_collect();

if ( '' === trim( $content ) ) {
	return;
}

$icon  = chetaru_gb_choice( $a['iconStyle'] ?? 'chevron', array( 'chevron', 'plus' ), 'chevron' );
$style = chetaru_gb_choice( $a['itemStyle'] ?? 'boxed', array( 'boxed', 'divided' ), 'boxed' );
$extra = empty( $a['allowMultiple'] ) ? array( 'data-single' => '1' ) : array();

printf(
	'<div %1$s>%2$s</div>',
	chetaru_gb_wrapper( array( 'ct-gb', 'ct-accordion', 'ct-accordion--icon-' . $icon, 'ct-accordion--' . $style ), '', $extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);

if ( ! empty( $a['faqSchema'] ) && $faqs ) {
	$entities = array();
	foreach ( $faqs as $faq ) {
		if ( '' === $faq['q'] || '' === $faq['a'] ) {
			continue;
		}
		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $faq['q'],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $faq['a'],
			),
		);
	}
	if ( $entities ) {
		printf(
			'<script type="application/ld+json">%s</script>',
			wp_json_encode(
				array(
					'@context'   => 'https://schema.org',
					'@type'      => 'FAQPage',
					'mainEntity' => $entities,
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
			)
		);
	}
}
