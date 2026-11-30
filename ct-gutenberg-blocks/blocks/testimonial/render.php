<?php
/**
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$quote = $a['quote'] ?? '';
if ( '' === trim( wp_strip_all_tags( $quote ) ) ) {
	return;
}

$align  = chetaru_gb_choice( $a['textAlign'] ?? 'left', array( 'left', 'center', 'right' ), 'left' );
$card   = chetaru_gb_choice( $a['cardStyle'] ?? 'card', array( 'card', 'plain' ), 'card' );
$rating = max( 0, min( 5, (int) ( $a['rating'] ?? 0 ) ) );
$name   = wp_strip_all_tags( $a['name'] ?? '' );
$role   = wp_strip_all_tags( $a['role'] ?? '' );
$avatar = chetaru_gb_image( $a['imageId'] ?? 0, $a['imageUrl'] ?? '', 'thumbnail', array( 'class' => 'ct-testimonial__avatar', 'alt' => $name ) );
?>
<figure <?php echo chetaru_gb_wrapper( array( 'ct-gb', 'ct-testimonial', 'ct-testimonial--' . $card, 'has-text-align-' . $align ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $rating ) : ?>
		<div class="ct-testimonial__rating" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: rating */ __( 'Rated %d out of 5', 'ct-gutenberg-blocks' ), $rating ) ); ?>">
			<?php
			for ( $i = 1; $i <= 5; $i++ ) {
				echo chetaru_gb_icon( 'star', 18, 'ct-gb-icon' . ( $i <= $rating ? ' is-filled' : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</div>
	<?php endif; ?>
	<blockquote class="ct-testimonial__quote"><p><?php echo wp_kses_post( $quote ); ?></p></blockquote>
	<?php if ( $name || $role || $avatar ) : ?>
		<figcaption class="ct-testimonial__author">
			<?php echo $avatar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="ct-testimonial__meta">
				<?php if ( $name ) : ?>
					<cite class="ct-testimonial__name"><?php echo esc_html( $name ); ?></cite>
				<?php endif; ?>
				<?php if ( $role ) : ?>
					<span class="ct-testimonial__role"><?php echo esc_html( $role ); ?></span>
				<?php endif; ?>
			</span>
		</figcaption>
	<?php endif; ?>
</figure>
