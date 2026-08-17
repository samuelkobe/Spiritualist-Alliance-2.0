<?php
/**
 * Block template: service-groups-loop.php
 *
 * Fetches all Service Group taxonomy terms and renders them as cards.
 * ACF fields on each term (set via wp-admin > Services > Service Groups):
 *   card_image — image array (url, alt)
 *   card_url   — URL string for the "Learn more" button
 *
 * ACF fields on the block itself:
 *   heading — optional h2 above the grid
 *   content — optional intro text below the heading
 */

$heading = get_field( 'heading' );
$content = get_field( 'content' );

$terms = get_terms( array(
	'taxonomy'   => 'service-group',
	'hide_empty' => false,
	'orderby'    => 'name',
	'order'      => 'ASC',
) );
?>

<div class="service-groups-loop">

	<?php if ( $heading ) : ?>
	<h2 class="service-groups-loop__heading"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $content ) : ?>
	<div class="service-groups-loop__content"><?php echo wp_kses_post( wpautop( $content ) ); ?></div>
	<?php endif; ?>

	<?php if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) : ?>

		<div class="service-groups-grid">

			<?php foreach ( $terms as $term ) :
				$image   = get_field( 'card_image', $term );
				$card_url = get_field( 'card_url',   $term );
			?>

			<article class="service-group-card">

				<?php if ( $image ) : ?>
				<figure class="service-group-card__image">
					<img
						src="<?php echo esc_url( $image['url'] ); ?>"
						alt="<?php echo esc_attr( $image['alt'] ); ?>"
						loading="lazy"
					>
				</figure>
				<?php endif; ?>

				<div class="service-group-card__body">

					<h3 class="service-group-card__title"><?php echo esc_html( $term->name ); ?></h3>

					<?php if ( $term->description ) : ?>
					<p class="service-group-card__description"><?php echo wp_kses_post( $term->description ); ?></p>
					<?php endif; ?>

					<?php if ( $card_url ) : ?>
					<div class="service-group-card__footer">
						<a href="<?php echo esc_url( $card_url ); ?>" class="service-group-card__btn">
							Learn more about <?php echo esc_html( $term->name ); ?>
						</a>
					</div>
					<?php endif; ?>

				</div>

			</article>

			<?php endforeach; ?>

		</div>

	<?php else : ?>

		<p class="service-groups-loop__empty">No service groups found.</p>

	<?php endif; ?>

</div>
