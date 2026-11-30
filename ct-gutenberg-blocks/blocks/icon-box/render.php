<?php
/**
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a         = $attributes;
$layout    = chetaru_gb_choice( $a['layout'] ?? 'top', array( 'top', 'left' ), 'top' );
$card      = chetaru_gb_choice( $a['cardStyle'] ?? 'card', array( 'card', 'bordered', 'plain' ), 'card' );
$shape     = chetaru_gb_choice( $a['iconShape'] ?? 'circle', array( 'circle', 'square', 'none' ), 'circle' );
$align     = chetaru_gb_choice( $a['textAlign'] ?? 'left', array( 'left', 'center', 'right' ), 'left' );
$title_tag = chetaru_gb_choice( $a['titleTag'] ?? 'h3', array( 'h2', 'h3', 'h4', 'h5', 'p' ), 'h3' );
$size      = max( 16, min( 96, (int) ( $a['iconSize'] ?? 28 ) ) );
$url       = $a['linkUrl'] ?? '';
$link_text = $a['linkText'] ?? '';
$title     = $a['title'] ?? '';

$classes = array( 'ct-gb', 'ct-icon-box', 'ct-icon-box--' . $layout, 'ct-icon-box--' . $card, 'has-text-align-' . $align );
if ( $url && '' === $link_text ) {
	$classes[] = 'is-linked';
}

$style = chetaru_gb_join_styles(
	chetaru_gb_style(
		array(
			'--ct-icon-size'  => $size . 'px',
			'--ct-icon-color' => $a['iconColor'] ?? '',
			'--ct-icon-bg'    => $a['iconBackground'] ?? '',
		)
	)
);

$icon = chetaru_gb_icon( $a['icon'] ?? '', $size );
?>
<div <?php echo chetaru_gb_wrapper( $classes, $style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php if ( $icon ) : ?>
		<div class="ct-icon-box__icon is-shape-<?php echo esc_attr( $shape ); ?>"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>
	<div class="ct-icon-box__body">
		<?php if ( '' !== trim( wp_strip_all_tags( $title ) ) ) : ?>
			<<?php echo $title_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- allow-listed. ?> class="ct-icon-box__title ct-gb-heading">
				<?php if ( $url && '' === $link_text ) : ?>
					<a class="ct-icon-box__stretched" href="<?php echo esc_url( $url ); ?>"><?php echo wp_kses_post( $title ); ?></a>
				<?php else : ?>
					<?php echo wp_kses_post( $title ); ?>
				<?php endif; ?>
			</<?php echo $title_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- allow-listed. ?>>
		<?php endif; ?>
		<?php if ( ! empty( $a['text'] ) ) : ?>
			<p class="ct-icon-box__text"><?php echo wp_kses_post( $a['text'] ); ?></p>
		<?php endif; ?>
		<?php if ( $url && '' !== $link_text ) : ?>
			<a class="ct-icon-box__link" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $link_text ); ?> <span aria-hidden="true">&rarr;</span></a>
		<?php endif; ?>
	</div>
</div>
