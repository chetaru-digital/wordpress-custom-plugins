<?php
/**
 * The final value is rendered server-side (SEO / no-JS); view.js animates it.
 *
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a        = $attributes;
$start    = (float) ( $a['start'] ?? 0 );
$end      = (float) ( $a['end'] ?? 0 );
$decimals = max( 0, min( 3, (int) ( $a['decimals'] ?? 0 ) ) );
$sep      = ! empty( $a['separator'] );
$duration = max( 300, min( 6000, (int) ( $a['duration'] ?? 2000 ) ) );
$align    = chetaru_gb_choice( $a['textAlign'] ?? 'center', array( 'left', 'center', 'right' ), 'center' );
$value    = $sep ? number_format_i18n( $end, $decimals ) : number_format( $end, $decimals, '.', '' );
$icon     = chetaru_gb_icon( $a['icon'] ?? '', 32, 'ct-gb-icon ct-counter__icon' );
?>
<div <?php echo chetaru_gb_wrapper( array( 'ct-gb', 'ct-counter', 'has-text-align-' . $align ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<div class="ct-counter__number">
		<?php if ( ! empty( $a['prefix'] ) ) : ?>
			<span class="ct-counter__affix"><?php echo esc_html( $a['prefix'] ); ?></span>
		<?php endif; ?>
		<span class="ct-counter__value"
			data-start="<?php echo esc_attr( $start ); ?>"
			data-end="<?php echo esc_attr( $end ); ?>"
			data-decimals="<?php echo esc_attr( $decimals ); ?>"
			data-separator="<?php echo $sep ? '1' : '0'; ?>"
			data-duration="<?php echo esc_attr( $duration ); ?>"><?php echo esc_html( $value ); ?></span>
		<?php if ( ! empty( $a['suffix'] ) ) : ?>
			<span class="ct-counter__affix"><?php echo esc_html( $a['suffix'] ); ?></span>
		<?php endif; ?>
	</div>
	<?php if ( ! empty( $a['label'] ) ) : ?>
		<p class="ct-counter__label"><?php echo wp_kses( $a['label'], array( 'strong' => array(), 'em' => array(), 'b' => array(), 'i' => array(), 'br' => array() ) ); ?></p>
	<?php endif; ?>
</div>
