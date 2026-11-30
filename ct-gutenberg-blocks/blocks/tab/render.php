<?php
/**
 * Panel ids, aria-labelledby and hidden are added by the parent Tabs block.
 *
 * @var string $content
 */
defined( 'ABSPATH' ) || exit;

printf(
	'<div %1$s>%2$s</div>',
	chetaru_gb_wrapper( array( 'ct-tab' ), '', array( 'role' => 'tabpanel', 'tabindex' => '0' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
);
