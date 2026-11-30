<?php
/**
 * @var array $attributes
 */
defined( 'ABSPATH' ) || exit;

$a         = $attributes;
$post_type = sanitize_key( $a['postType'] ?? 'post' );
$pt_object = get_post_type_object( $post_type );
if ( ! $pt_object || ! is_post_type_viewable( $pt_object ) ) {
	return;
}

$order_by = chetaru_gb_choice( $a['orderBy'] ?? 'date', array( 'date', 'title', 'modified', 'menu_order', 'rand', 'comment_count' ), 'date' );
$args     = array(
	'post_type'           => $post_type,
	'post_status'         => 'publish',
	'posts_per_page'      => max( 1, min( 24, (int) ( $a['count'] ?? 6 ) ) ),
	'offset'              => max( 0, min( 50, (int) ( $a['offset'] ?? 0 ) ) ),
	'orderby'             => $order_by,
	'order'               => 'asc' === ( $a['order'] ?? 'desc' ) ? 'ASC' : 'DESC',
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
);

$categories = array_filter( array_map( 'absint', (array) ( $a['categories'] ?? array() ) ) );
if ( 'post' === $post_type && $categories ) {
	$args['category__in'] = $categories;
}

$current_id = chetaru_gb_is_editor_preview() ? get_the_ID() : ( is_singular() ? get_queried_object_id() : 0 );
if ( ! empty( $a['excludeCurrent'] ) && $current_id ) {
	$args['post__not_in'] = array( $current_id );
}

/** Filter: adjust the Post Grid query. */
$query = new WP_Query( apply_filters( 'chetaru_gb_post_grid_query_args', $args, $a ) );
if ( ! $query->have_posts() ) {
	return;
}

$columns   = max( 1, min( 4, (int) ( $a['columns'] ?? 3 ) ) );
$title_tag = chetaru_gb_choice( $a['titleTag'] ?? 'h3', array( 'h2', 'h3', 'h4', 'p' ), 'h3' );
$ratio     = chetaru_gb_choice( $a['imageRatio'] ?? '16/10', array( '16/10', '16/9', '4/3', '1/1', 'auto' ), '16/10' );
$excerpt_n = max( 5, min( 60, (int) ( $a['excerptLength'] ?? 20 ) ) );
$read_more = (string) ( $a['readMoreText'] ?? '' );
$show_cat  = ! empty( $a['showCategory'] ) && 'post' === $post_type;

$style = chetaru_gb_join_styles( chetaru_gb_style( array( '--ct-ratio' => 'auto' === $ratio ? '' : $ratio ) ) );
?>
<div <?php echo chetaru_gb_wrapper( array( 'ct-gb', 'ct-post-grid', 'has-cols-' . $columns ), $style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php
	while ( $query->have_posts() ) :
		$query->the_post();
		$title = get_the_title();
		?>
		<article class="ct-post-card">
			<?php if ( ! empty( $a['showImage'] ) && has_post_thumbnail() ) : ?>
				<a class="ct-post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
					<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
				</a>
			<?php endif; ?>
			<div class="ct-post-card__body">
				<?php if ( ! empty( $a['showDate'] ) || $show_cat ) : ?>
					<div class="ct-post-card__meta">
						<?php if ( $show_cat ) : ?>
							<?php $cats = get_the_category(); ?>
							<?php if ( $cats ) : ?>
								<span class="ct-post-card__cat"><?php echo esc_html( $cats[0]->name ); ?></span>
							<?php endif; ?>
						<?php endif; ?>
						<?php if ( ! empty( $a['showDate'] ) ) : ?>
							<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<<?php echo $title_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- allow-listed. ?> class="ct-post-card__title ct-gb-heading"><a href="<?php the_permalink(); ?>"><?php echo esc_html( wp_strip_all_tags( $title ) ); ?></a></<?php echo $title_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- allow-listed. ?>>
				<?php if ( ! empty( $a['showExcerpt'] ) ) : ?>
					<p class="ct-post-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), $excerpt_n ) ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $a['showReadMore'] ) && '' !== $read_more ) : ?>
					<a class="ct-post-card__more" href="<?php the_permalink(); ?>"><?php echo esc_html( $read_more ); ?><span class="ct-gb-sr-only">: <?php echo esc_html( wp_strip_all_tags( $title ) ); ?></span> <span aria-hidden="true">&rarr;</span></a>
				<?php endif; ?>
			</div>
		</article>
	<?php endwhile; ?>
</div>
<?php
wp_reset_postdata();
