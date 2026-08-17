<?php
/**
 * Template part: single-service-events.php
 *
 * Renders upcoming events linked to the current service post.
 * Appended via the `the_content` filter in functions.php.
 *
 * Events are linked via the `related_service` relationship field on each event.
 * Only events with a start_date >= yesterday are shown, ordered ASC.
 */

$service_id = get_the_ID();
$yesterday  = date( 'Ymd', strtotime( '-1 day' ) );

$events = new WP_Query( [
	'post_type'      => 'event',
	'posts_per_page' => -1,
	'meta_key'       => 'start_date',
	'orderby'        => 'meta_value',
	'order'          => 'ASC',
	'meta_query'     => [
		'relation' => 'AND',
		[
			'key'     => 'related_service',
			'value'   => '"' . $service_id . '"',
			'compare' => 'LIKE',
		],
		[
			'key'     => 'start_date',
			'value'   => $yesterday,
			'compare' => '>=',
			'type'    => 'NUMERIC',
		],
	],
] );

if ( ! $events->have_posts() ) return;

$loc_labels = [
	'both'   => 'In Person & Online',
	'person' => 'In Person',
	'online' => 'Online',
];

?>
<div class="sa-service-events">

	<h2 class="sa-service-events__heading"><?php esc_html_e( 'Upcoming Events', 'spiritualist-alliance' ); ?></h2>

	<div class="sa-service-events__grid">

		<?php while ( $events->have_posts() ) : $events->the_post();
			$start_date = get_field( 'start_date' );
			$start_time = get_field( 'start_time' );
			$end_time   = get_field( 'end_time' );
			$loc_type   = get_field( 'location_type' ) ?: 'both';
			$loc_label  = $loc_labels[ $loc_type ] ?? '';
		?>

		<article class="sa-service-event-card">

			<?php if ( has_post_thumbnail() ) : ?>
			<a href="<?php the_permalink(); ?>" class="sa-service-event-card__image" tabindex="-1" aria-hidden="true">
				<?php the_post_thumbnail( 'medium_large' ); ?>
			</a>
			<?php endif; ?>

			<div class="sa-service-event-card__body">

				<?php if ( $loc_label ) : ?>
				<p class="sa-service-event-card__type"><?php echo esc_html( $loc_label ); ?></p>
				<?php endif; ?>

				<h3 class="sa-service-event-card__title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h3>

				<?php if ( $start_date ) : ?>
				<p class="sa-service-event-card__date">
					<?php
					echo esc_html( $start_date );
					if ( $start_time ) {
						echo ' &bull; ' . esc_html( $start_time );
						if ( $end_time ) {
							echo ' &ndash; ' . esc_html( $end_time );
						}
					}
					?>
				</p>
				<?php endif; ?>

				<a href="<?php the_permalink(); ?>" class="sa-service-event-card__link">
					<?php esc_html_e( 'View Event', 'spiritualist-alliance' ); ?>
				</a>

			</div>

		</article>

		<?php endwhile; wp_reset_postdata(); ?>

	</div>

</div>
