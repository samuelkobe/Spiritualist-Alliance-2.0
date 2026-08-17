<?php
/**
 * Block template: upcoming-events-loop.php
 *
 * Queries and renders a grid of upcoming events.
 * Controlled by ACF fields on the block:
 *   heading         — optional heading above the grid
 *   content         — optional intro text below the heading
 *   events_count    — number of events to show (default 4)
 *   show_view_all   — toggle the "See All" button (default true)
 *   view_all_label  — button text (default "See All Events")
 *   button_url      — button link URL
 */

$heading        = get_field( 'heading' );
$content        = get_field( 'content' );
$events_count   = (int) get_field( 'events_count' ) ?: 4;
$show_view_all  = get_field( 'show_view_all' );
$view_all_label = get_field( 'view_all_label' ) ?: 'See All Events';
$view_all_url   = get_field( 'button_url' );

// Same 24-hour grace cutoff used by the front-end filter in functions.php
$cutoff = date( 'Y-m-d', strtotime( '-1 day' ) );

$events = new WP_Query( array(
	'post_type'      => 'event',
	'posts_per_page' => $events_count,
	'meta_key'       => 'start_date',
	'orderby'        => 'meta_value',
	'order'          => 'ASC',
	'meta_query'     => array(
		array(
			'key'     => 'start_date',
			'value'   => $cutoff,
			'compare' => '>=',
			'type'    => 'DATE',
		),
	),
) );
?>

<div class="upcoming-events-loop">

	<?php if ( $heading ) : ?>
	<h2 class="upcoming-events-loop__heading"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $content ) : ?>
	<div class="upcoming-events-loop__content"><?php echo wp_kses_post( wpautop( $content ) ); ?></div>
	<?php endif; ?>

	<?php if ( $events->have_posts() ) : ?>

		<div class="upcoming-events-grid" style="--event-count: <?php echo esc_attr( $events_count ); ?>">

			<?php while ( $events->have_posts() ) : $events->the_post(); ?>

				<?php
				// Explicitly pass the post ID — inside an ACF block template,
				// get_field() without an ID resolves against the block context, not the loop post.
				$event_id   = get_the_ID();
				$start_date = get_field( 'start_date', $event_id );
				$end_date   = get_field( 'end_date',   $event_id );
				$start_time = get_field( 'start_time', $event_id );
				$end_time   = get_field( 'end_time',   $event_id );
				?>

				<article class="upcoming-event-card">

					<?php if ( has_post_thumbnail() ) : ?>
					<a href="<?php the_permalink(); ?>" class="upcoming-event-card__image" tabindex="-1" aria-hidden="true">
						<?php the_post_thumbnail( 'medium_large' ); ?>
					</a>
					<?php endif; ?>

					<div class="upcoming-event-card__body">

						<?php if ( $start_date ) : ?>
						<p class="upcoming-event-card__date">
							<?php
							// Show date range only if end_date is set and differs from start_date
							if ( $end_date && $end_date !== $start_date ) {
								echo esc_html( $start_date ) . ' &ndash; ' . esc_html( $end_date );
							} else {
								echo esc_html( $start_date );
							}
							?>
							<?php if ( $start_time ) : ?>
							<span class="upcoming-event-card__time">
								| <?php echo esc_html( $start_time ); ?>
								<?php if ( $end_time ) echo '&ndash; ' . esc_html( $end_time ); ?>
							</span>
							<?php endif; ?>
						</p>
						<?php endif; ?>

						<h3 class="upcoming-event-card__title">
							<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						</h3>

					</div>

				</article>

			<?php endwhile; wp_reset_postdata(); ?>

		</div>

		<?php if ( $show_view_all && $view_all_url ) : ?>
		<div class="upcoming-events-loop__footer">
			<a href="<?php echo esc_url( $view_all_url ); ?>" class="upcoming-events-loop__btn">
				<?php echo esc_html( $view_all_label ); ?>
			</a>
		</div>
		<?php endif; ?>

	<?php else : ?>

		<p class="upcoming-events-loop__empty">No upcoming events at this time.</p>

	<?php endif; ?>

</div>
