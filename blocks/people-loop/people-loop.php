<?php
/**
 * Block template: people-loop.php
 *
 * Queries and renders a grid of person posts.
 * Controlled by ACF fields on the block:
 *   heading        — optional heading above the grid
 *   content        — optional intro text below the heading
 *   people_count   — number of people to display (default 12)
 *   show_view_all  — toggle the "See All" button
 *   view_all_label — button text
 *   button_url     — button link
 */

$heading        = get_field( 'heading' );
$content        = get_field( 'content' );
$speaker_types  = get_field( 'speaker_types' );
$people_count   = (int) get_field( 'people_count' ) ?: 12;
$show_view_all  = get_field( 'show_view_all' );
$view_all_label = get_field( 'view_all_label' ) ?: 'Meet Our Team';
$view_all_url   = get_field( 'button_url' );

$query_args = array(
	'post_type'      => 'person',
	'posts_per_page' => $people_count,
	'orderby'        => 'title',
	'order'          => 'ASC',
	// Show people whose show_in_loop is on (1) OR not yet saved (field absent).
	// This means the default is always visible — only an explicit off hides someone.
	'meta_query'     => array(
		'relation' => 'OR',
		array(
			'key'     => 'show_in_loop',
			'value'   => '1',
			'compare' => '=',
		),
		array(
			'key'     => 'show_in_loop',
			'compare' => 'NOT EXISTS',
		),
	),
);

// Filter by selected speaker types; empty = show all.
if ( ! empty( $speaker_types ) ) {
	$query_args['tax_query'] = array( array(
		'taxonomy' => 'speaker-type',
		'field'    => 'term_id',
		'terms'    => $speaker_types,
	) );
}

$people = new WP_Query( $query_args );

// Sort: Minister of the Church first, then by display_order (lower = earlier),
// then alphabetically for anyone without an explicit order.
if ( $people->have_posts() ) {
	usort( $people->posts, function( $a, $b ) {
		// 1. Head minister always wins.
		$a_head = (bool) get_post_meta( $a->ID, 'is_head_minister', true );
		$b_head = (bool) get_post_meta( $b->ID, 'is_head_minister', true );
		if ( $a_head !== $b_head ) return $a_head ? -1 : 1;

		// 2. Explicit display_order — blank means "no preference".
		$a_order     = get_post_meta( $a->ID, 'display_order', true );
		$b_order     = get_post_meta( $b->ID, 'display_order', true );
		$a_has_order = ( $a_order !== '' && $a_order !== false );
		$b_has_order = ( $b_order !== '' && $b_order !== false );

		if ( $a_has_order && ! $b_has_order ) return -1;
		if ( ! $a_has_order && $b_has_order ) return 1;
		if ( $a_has_order && $b_has_order ) {
			$diff = (int) $a_order - (int) $b_order;
			if ( $diff !== 0 ) return $diff;
		}

		// 3. Fall back to alphabetical.
		return strcmp( $a->post_title, $b->post_title );
	} );
	$people->rewind_posts();
}
?>

<div class="people-loop">

	<?php if ( $heading ) : ?>
	<h2 class="people-loop__heading"><?php echo esc_html( $heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $content ) : ?>
	<div class="people-loop__content"><?php echo wp_kses_post( wpautop( $content ) ); ?></div>
	<?php endif; ?>

	<?php if ( $people->have_posts() ) : ?>

		<div class="people-grid">

			<?php while ( $people->have_posts() ) : $people->the_post();
				$person_id = get_the_ID();
				$roles     = get_the_terms( $person_id, 'speaker-type' );
				$role_name = ( $roles && ! is_wp_error( $roles ) ) ? $roles[0]->name : '';
			?>

			<article class="person-card">

				<?php if ( has_post_thumbnail() ) : ?>
				<a href="<?php the_permalink(); ?>" class="person-card__image" tabindex="-1" aria-hidden="true">
					<?php the_post_thumbnail( 'medium_large' ); ?>
				</a>
				<?php endif; ?>

				<div class="person-card__body">

					<?php if ( $role_name ) : ?>
					<p class="person-card__role"><?php echo esc_html( $role_name ); ?></p>
					<?php endif; ?>

					<h3 class="person-card__name">
						<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
					</h3>

					<a href="<?php the_permalink(); ?>" class="person-card__link">View Profile</a>

				</div>

			</article>

			<?php endwhile; wp_reset_postdata(); ?>

		</div>

		<?php if ( $show_view_all && $view_all_url ) : ?>
		<div class="people-loop__footer">
			<a href="<?php echo esc_url( $view_all_url ); ?>" class="people-loop__btn">
				<?php echo esc_html( $view_all_label ); ?>
			</a>
		</div>
		<?php endif; ?>

	<?php else : ?>

		<p class="people-loop__empty">No people found.</p>

	<?php endif; ?>

</div>
