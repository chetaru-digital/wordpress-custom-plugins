<?php
/**
 * The button reuses the Buttons stylesheet (declared as a style dependency in assets.php).
 *
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a        = $attributes;
$featured = ! empty( $a['featured'] );
$features = array();
foreach ( preg_split( '/\r\n|\r|\n/', (string) ( $a['features'] ?? '' ) ) as $line ) {
	$line = trim( $line );
	if ( '' === $line ) {
		continue;
	}
	$features[] = array(
		'excluded' => 0 === strpos( $line, '-' ),
		'text'     => preg_replace( '/^[-+]\s*/', '', $line ),
	);
}

$classes = array( 'ct-gb', 'ct-pricing' );
if ( $featured ) {
	$classes[] = 'is-featured';
}
$button_text = $a['buttonText'] ?? '';
$button_url  = $a['buttonUrl'] ?? '';
?>
<div <?php echo chetaru_gb_wrapper( $classes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $featured && ! empty( $a['badge'] ) ) : ?>
		<span class="ct-pricing__badge"><?php echo esc_html( $a['badge'] ); ?></span>
	<?php endif; ?>
	<?php if ( ! empty( $a['title'] ) ) : ?>
		<h3 class="ct-pricing__title ct-gb-heading"><?php echo esc_html( wp_strip_all_tags( $a['title'] ) ); ?></h3>
	<?php endif; ?>
	<?php if ( ! empty( $a['description'] ) ) : ?>
		<p class="ct-pricing__desc"><?php echo wp_kses_post( $a['description'] ); ?></p>
	<?php endif; ?>
	<div class="ct-pricing__price">
		<span class="ct-pricing__currency"><?php echo esc_html( $a['currency'] ?? '' ); ?></span>
		<span class="ct-pricing__amount"><?php echo esc_html( wp_strip_all_tags( $a['price'] ?? '' ) ); ?></span>
		<span class="ct-pricing__period"><?php echo esc_html( $a['period'] ?? '' ); ?></span>
	</div>
	<?php if ( $features ) : ?>
		<ul class="ct-pricing__features">
			<?php foreach ( $features as $feature ) : ?>
				<li<?php echo $feature['excluded'] ? ' class="is-excluded"' : ''; ?>>
					<?php echo chetaru_gb_icon( $feature['excluded'] ? 'x' : 'check', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>
						<?php if ( $feature['excluded'] ) : ?>
							<span class="ct-gb-sr-only"><?php esc_html_e( 'Not included:', 'ct-gutenberg-blocks' ); ?></span>
						<?php endif; ?>
						<?php echo esc_html( $feature['text'] ); ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( $button_text ) : ?>
		<?php if ( $button_url ) : ?>
			<a class="ct-button ct-button--<?php echo $featured ? 'primary' : 'outline'; ?> ct-button--md ct-pricing__button" href="<?php echo esc_url( $button_url ); ?>"><?php echo esc_html( $button_text ); ?></a>
		<?php else : ?>
			<span class="ct-button ct-button--<?php echo $featured ? 'primary' : 'outline'; ?> ct-button--md ct-pricing__button"><?php echo esc_html( $button_text ); ?></span>
		<?php endif; ?>
	<?php endif; ?>
</div>
