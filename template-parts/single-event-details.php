<?php
/**
 * Template part: single-event-details.php
 *
 * Renders the ministers & guest speakers sections for single event pages.
 * Appended after the post content via the `the_content` filter in functions.php.
 * Date/time and location are in single-event-meta.php (prepended before content).
 *
 * Fields used:
 *   event_ministers (relationship → person)
 *   guest_speaker_toggle, speaker (relationship → person)
 */

$ministers            = get_field( 'event_ministers' );
$guest_speaker_toggle = get_field( 'guest_speaker_toggle' );
$guest_speakers       = get_field( 'speaker' );

if ( empty( $ministers ) && ! ( $guest_speaker_toggle && ! empty( $guest_speakers ) ) ) return;

?>
<div class="sa-event-details">

	<?php /* ── Ministers & Speakers ───────────────────────────── */ ?>
	<?php if ( ! empty( $ministers ) ) : ?>
	<div class="sa-event-speakers">
		<h3 class="sa-event-speakers__heading"><?php esc_html_e( 'Ministers & Speakers', 'spiritualist-alliance' ); ?></h3>
		<div class="sa-speakers-grid">
			<?php foreach ( $ministers as $person ) :
				$roles     = get_the_terms( $person->ID, 'speaker-type' );
				$role_name = ( $roles && ! is_wp_error( $roles ) )
					? implode( ', ', array_map( fn( $r ) => $r->name, $roles ) )
					: '';
				$permalink = get_permalink( $person->ID );
				$thumbnail = get_the_post_thumbnail( $person->ID, 'medium_large' );
			?>
			<article class="person-card">

				<?php if ( $thumbnail ) : ?>
				<a href="<?php echo esc_url( $permalink ); ?>" class="person-card__image" tabindex="-1" aria-hidden="true">
					<?php echo $thumbnail; ?>
				</a>
				<?php endif; ?>

				<div class="person-card__body">
					<?php if ( $role_name ) : ?>
					<p class="person-card__role"><?php echo esc_html( $role_name ); ?></p>
					<?php endif; ?>
					<h4 class="person-card__name">
						<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( get_the_title( $person->ID ) ); ?></a>
					</h4>
					<a href="<?php echo esc_url( $permalink ); ?>" class="person-card__link">
						<?php esc_html_e( 'View Profile', 'spiritualist-alliance' ); ?>
					</a>
				</div>

			</article>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>

	<?php /* ── Guest Speakers ───────────────────────────────── */ ?>
	<?php if ( $guest_speaker_toggle && ! empty( $guest_speakers ) ) : ?>
	<div class="sa-event-speakers sa-event-speakers--guests">
		<h3 class="sa-event-speakers__heading"><?php esc_html_e( 'Guest Speakers', 'spiritualist-alliance' ); ?></h3>
		<div class="sa-speakers-grid">
			<?php foreach ( $guest_speakers as $person ) :
				$roles     = get_the_terms( $person->ID, 'speaker-type' );
				$role_name = ( $roles && ! is_wp_error( $roles ) )
					? implode( ', ', array_map( fn( $r ) => $r->name, $roles ) )
					: '';
				$permalink = get_permalink( $person->ID );
				$thumbnail = get_the_post_thumbnail( $person->ID, 'medium_large' );
			?>
			<article class="person-card">

				<?php if ( $thumbnail ) : ?>
				<a href="<?php echo esc_url( $permalink ); ?>" class="person-card__image" tabindex="-1" aria-hidden="true">
					<?php echo $thumbnail; ?>
				</a>
				<?php endif; ?>

				<div class="person-card__body">
					<?php if ( $role_name ) : ?>
					<p class="person-card__role"><?php echo esc_html( $role_name ); ?></p>
					<?php endif; ?>
					<h4 class="person-card__name">
						<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( get_the_title( $person->ID ) ); ?></a>
					</h4>
					<a href="<?php echo esc_url( $permalink ); ?>" class="person-card__link">
						<?php esc_html_e( 'View Profile', 'spiritualist-alliance' ); ?>
					</a>
				</div>

			</article>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>

</div>
