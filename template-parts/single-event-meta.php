<?php
/**
 * Template part: single-event-meta.php
 *
 * Renders the date/time and location block for single event pages.
 * Prepended before the post content via the `the_content` filter in functions.php.
 *
 * Fields used:
 *   start_date, end_date, start_time, end_time
 *   location_type, event_address, zoom_link, meeting_id, passcode
 */

$start_date    = get_field( 'start_date' );
$end_date      = get_field( 'end_date' );
$start_time    = get_field( 'start_time' );
$end_time      = get_field( 'end_time' );
$location_type = get_field( 'location_type' ) ?: 'both';
$event_address = get_field( 'event_address' );
$zoom_link     = get_field( 'zoom_link' );
$meeting_id    = get_field( 'meeting_id' );
$passcode      = get_field( 'passcode' );

$show_address = in_array( $location_type, [ 'both', 'person' ], true );
$show_zoom    = in_array( $location_type, [ 'both', 'online' ], true );

if ( ! $start_date && ! $show_address && ! $show_zoom ) return;

?>
<div class="sa-event-meta">

	<?php if ( $start_date ) : ?>
	<div class="sa-event-meta__dates">
		<span class="sa-event-meta__label"><?php esc_html_e( 'Date & Time', 'spiritualist-alliance' ); ?></span>
		<p class="sa-event-meta__date">
			<?php
			echo esc_html( $start_date );
			if ( $end_date && $end_date !== $start_date ) {
				echo ' &ndash; ' . esc_html( $end_date );
			}
			?>
		</p>
		<?php if ( $start_time ) : ?>
		<p class="sa-event-meta__time">
			<?php
			echo esc_html( $start_time );
			if ( $end_time ) {
				echo ' &ndash; ' . esc_html( $end_time );
			}
			?>
		</p>
		<?php endif; ?>
	</div>
	<?php endif; ?>

	<?php if ( $show_address && $event_address ) : ?>
	<div class="sa-event-meta__location">
		<span class="sa-event-meta__label"><?php esc_html_e( 'Location', 'spiritualist-alliance' ); ?></span>
		<p class="sa-event-meta__address"><?php echo wp_kses_post( $event_address ); ?></p>
	</div>
	<?php endif; ?>

	<?php if ( $show_zoom && $zoom_link ) : ?>
	<div class="sa-event-meta__zoom">
		<span class="sa-event-meta__label"><?php esc_html_e( 'Online', 'spiritualist-alliance' ); ?></span>
		<a href="<?php echo esc_url( $zoom_link ); ?>" class="sa-event-zoom__btn" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'Join on Zoom', 'spiritualist-alliance' ); ?>
		</a>
		<?php if ( $meeting_id ) : ?>
		<p class="sa-event-zoom__detail">
			<span><?php esc_html_e( 'Meeting ID:', 'spiritualist-alliance' ); ?></span>
			<?php echo esc_html( $meeting_id ); ?>
		</p>
		<?php endif; ?>
		<?php if ( $passcode ) : ?>
		<p class="sa-event-zoom__detail">
			<span><?php esc_html_e( 'Passcode:', 'spiritualist-alliance' ); ?></span>
			<?php echo esc_html( $passcode ); ?>
		</p>
		<?php endif; ?>
	</div>
	<?php endif; ?>

</div>
