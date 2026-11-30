<?php
/**
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$name  = wp_strip_all_tags( $a['name'] ?? '' );
$role  = wp_strip_all_tags( $a['role'] ?? '' );
$align = chetaru_gb_choice( $a['textAlign'] ?? 'center', array( 'left', 'center', 'right' ), 'center' );
$shape = chetaru_gb_choice( $a['imageShape'] ?? 'rounded', array( 'rounded', 'circle', 'square' ), 'rounded' );
$photo = chetaru_gb_image( $a['imageId'] ?? 0, $a['imageUrl'] ?? '', 'medium_large', array( 'class' => 'ct-team__photo', 'alt' => $name ) );

$socials = array(
	'linkedin'  => array( 'linkedin', 'LinkedIn' ),
	'xSocial'   => array( 'x-social', 'X' ),
	'facebook'  => array( 'facebook', 'Facebook' ),
	'instagram' => array( 'instagram', 'Instagram' ),
	'youtube'   => array( 'youtube', 'YouTube' ),
	'website'   => array( 'globe', __( 'Website', 'ct-gutenberg-blocks' ) ),
	'email'     => array( 'mail', __( 'Email', 'ct-gutenberg-blocks' ) ),
);
$links = array();
foreach ( $socials as $key => $meta ) {
	$value = trim( (string) ( $a[ $key ] ?? '' ) );
	if ( '' === $value ) {
		continue;
	}
	if ( 'email' === $key ) {
		$email = sanitize_email( $value );
		if ( ! $email ) {
			continue;
		}
		$href = 'mailto:' . antispambot( $email );
	} else {
		$href = esc_url( $value );
		if ( ! $href ) {
			continue;
		}
	}
	/* translators: 1: person name, 2: network name */
	$label   = $name ? sprintf( __( '%1$s on %2$s', 'ct-gutenberg-blocks' ), $name, $meta[1] ) : $meta[1];
	$links[] = sprintf(
		'<li><a href="%1$s"%2$s aria-label="%3$s">%4$s</a></li>',
		$href, // esc_url() above, or mailto: from sanitize_email() + antispambot().
		'email' === $key ? '' : ' target="_blank" rel="noopener noreferrer"',
		esc_attr( $label ),
		chetaru_gb_icon( $meta[0], 18 )
	);
}
?>
<div <?php echo chetaru_gb_wrapper( array( 'ct-gb', 'ct-team', 'has-text-align-' . $align, 'is-image-' . $shape ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<div class="ct-team__body">
		<?php if ( $name ) : ?>
			<h3 class="ct-team__name ct-gb-heading"><?php echo esc_html( $name ); ?></h3>
		<?php endif; ?>
		<?php if ( $role ) : ?>
			<p class="ct-team__role"><?php echo esc_html( $role ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $a['bio'] ) ) : ?>
			<p class="ct-team__bio"><?php echo wp_kses_post( $a['bio'] ); ?></p>
		<?php endif; ?>
		<?php if ( $links ) : ?>
			<ul class="ct-team__social"><?php echo implode( '', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></ul>
		<?php endif; ?>
	</div>
</div>
