<?php
/**
 * Builds the tab list from the inner tab labels and wires the ARIA ids/hidden state into
 * the already-rendered panels, so the markup is complete before any JS runs.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */
defined( 'ABSPATH' ) || exit;

$labels = array();
foreach ( $block->inner_blocks as $inner ) {
	if ( 'chetaru/tab' === $inner->name ) {
		$labels[] = isset( $inner->attributes['label'] ) ? (string) $inner->attributes['label'] : '';
	}
}
if ( ! $labels ) {
	return;
}

$uid = wp_unique_id( 'ct-tabs-' );

// Panels: give each top-level panel its id / aria-labelledby. Nested tabs were processed
// by their own parent earlier and already carry an id, so they are skipped.
$processor = new WP_HTML_Tag_Processor( $content );
$index     = 0;
while ( $processor->next_tag( array( 'class_name' => 'ct-tab' ) ) ) {
	if ( 'tabpanel' !== $processor->get_attribute( 'role' ) || null !== $processor->get_attribute( 'id' ) ) {
		continue;
	}
	$processor->set_attribute( 'id', $uid . '-panel-' . $index );
	$processor->set_attribute( 'aria-labelledby', $uid . '-tab-' . $index );
	if ( $index > 0 ) {
		$processor->set_attribute( 'hidden', true );
	}
	$index++;
}
$panels = $processor->get_updated_html();

$nav = '';
foreach ( $labels as $i => $label ) {
	$text = trim( wp_strip_all_tags( $label ) );
	$nav .= sprintf(
		'<button type="button" class="ct-tabs__tab%1$s" role="tab" id="%2$s-tab-%3$d" aria-controls="%2$s-panel-%3$d" aria-selected="%4$s" tabindex="%5$d">%6$s</button>',
		0 === $i ? ' is-active' : '',
		esc_attr( $uid ),
		$i,
		0 === $i ? 'true' : 'false',
		0 === $i ? 0 : -1,
		esc_html( '' !== $text ? $text : sprintf( /* translators: %d: tab number */ __( 'Tab %d', 'ct-gutenberg-blocks' ), $i + 1 ) )
	);
}

$nav_align = chetaru_gb_choice( $attributes['navAlign'] ?? 'left', array( 'left', 'center', 'stretch' ), 'left' );
$style     = chetaru_gb_choice( $attributes['tabStyle'] ?? 'underline', array( 'underline', 'pills', 'boxed' ), 'underline' );

printf(
	'<div %1$s><div class="ct-tabs__nav" role="tablist">%2$s</div><div class="ct-tabs__panels">%3$s</div></div>',
	chetaru_gb_wrapper( array( 'ct-gb', 'ct-tabs', 'ct-tabs--' . $style, 'is-nav-' . $nav_align ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$nav, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$panels // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
