<?php
/**
 * Template for the Person CPT archive.
 *
 * Groups people by their PRIMARY speaker-type — the type that appears
 * earliest in the configured order (Theme Settings > Speaker Type Order).
 * People with multiple types are assigned to exactly one group, preventing
 * duplicates and respecting the editor-defined priority order.
 *
 * @package Spiritualist Alliance 2.0
 */

// ── Display order ────────────────────────────────────────────────────────────
// Pulled from Theme Settings options page. Fallback to hardcoded slugs if
// nothing has been saved yet.
$order_rows = get_field( 'speaker_type_order', 'option' );
if ( ! empty( $order_rows ) ) {
	$speaker_type_order = array_values( array_filter( array_map( function ( $row ) {
		$term = $row['speaker_type'] ?? null;
		return ( $term && is_object( $term ) ) ? $term->slug : null;
	}, $order_rows ) ) );
} else {
	$speaker_type_order = [
		'minister',
		'student',
		'chairperson',
		'speaker',
		'guest-speaker',
	];
}

// ── Fetch all visible people (one query) ─────────────────────────────────────
$all_people_query = new WP_Query( [
	'post_type'      => 'person',
	'posts_per_page' => -1,
	'orderby'        => 'title',
	'order'          => 'ASC',
	'meta_query'     => [
		'relation' => 'OR',
		[ 'key' => 'show_in_loop', 'value' => '1', 'compare' => '=' ],
		[ 'key' => 'show_in_loop', 'compare' => 'NOT EXISTS' ],
	],
] );

// ── Assign each person to their primary group ─────────────────────────────────
// Primary = whichever of their types appears earliest in $speaker_type_order.
// People with only unknown types go into the group of their first type.
$groups = []; // [ slug => [ 'term' => WP_Term, 'posts' => [ WP_Post, ... ] ] ]

if ( $all_people_query->have_posts() ) {
	while ( $all_people_query->have_posts() ) {
		$all_people_query->the_post();
		global $post;

		$terms = get_the_terms( $post->ID, 'speaker-type' );
		if ( empty( $terms ) || is_wp_error( $terms ) ) continue;

		// Find the term with the lowest position in the configured order.
		$primary  = null;
		$best_pos = PHP_INT_MAX;
		foreach ( $terms as $term ) {
			$pos = array_search( $term->slug, $speaker_type_order );
			$pos = ( $pos !== false ) ? $pos : PHP_INT_MAX;
			if ( $pos < $best_pos ) {
				$best_pos = $pos;
				$primary  = $term;
			}
		}
		// For people with no configured type, use their first term.
		if ( ! $primary ) $primary = $terms[0];

		if ( ! isset( $groups[ $primary->slug ] ) ) {
			$groups[ $primary->slug ] = [ 'term' => $primary, 'posts' => [] ];
		}
		$groups[ $primary->slug ]['posts'][] = $post;
	}
	wp_reset_postdata();
}

// ── Sort groups by configured order ──────────────────────────────────────────
uksort( $groups, function ( $a, $b ) use ( $speaker_type_order ) {
	$pa = ( ( $i = array_search( $a, $speaker_type_order ) ) !== false ) ? $i : PHP_INT_MAX;
	$pb = ( ( $i = array_search( $b, $speaker_type_order ) ) !== false ) ? $i : PHP_INT_MAX;
	if ( $pa === PHP_INT_MAX && $pb === PHP_INT_MAX ) return strcmp( $a, $b );
	return $pa - $pb;
} );

// ── Render ────────────────────────────────────────────────────────────────────
get_header();

if (
	! function_exists( 'elementor_theme_do_location' )
	||
	! elementor_theme_do_location( 'archive' )
) {

	echo blocksy_output_hero_section( [ 'type' => 'type-2' ] );

	?>

	<div class="ct-container" <?php echo wp_kses_post( blocksy_sidebar_position_attr() ); ?> <?php echo blocksy_get_v_spacing(); ?>>
		<section>

			<?php echo blocksy_output_hero_section( [ 'type' => 'type-1' ] ); ?>

			<?php if ( ! empty( $groups ) ) : ?>

				<?php foreach ( $groups as $slug => $group_data ) :

					$term = $group_data['term'];

					// Respect the "Visible on Ministers & Speakers Page" toggle.
					$show = get_field( 'show_on_archive', $term );
					if ( $show !== null && ! $show ) continue;

					// Sort posts within group:
					// 1. Minister of the Church, 2. display_order, 3. alphabetical.
					$posts = $group_data['posts'];
					usort( $posts, function ( $a, $b ) {
						$a_head = (bool) get_post_meta( $a->ID, 'is_head_minister', true );
						$b_head = (bool) get_post_meta( $b->ID, 'is_head_minister', true );
						if ( $a_head !== $b_head ) return $a_head ? -1 : 1;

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
						return strcmp( $a->post_title, $b->post_title );
					} );

					$post_ids = array_map( fn( $p ) => $p->ID, $posts );

					$group_query = new WP_Query( [
						'post_type'      => 'person',
						'posts_per_page' => -1,
						'post__in'       => $post_ids,
						'orderby'        => 'post__in',
					] );

					if ( $group_query->have_posts() ) :
						global $wp_query;
						$original_query = $wp_query;
						$wp_query       = $group_query;
						?>

						<h2 class="sa-people-group-heading" data-reveal="bottom:no"><?php echo esc_html( $term->name ); ?>(s)</h2>
						<?php echo blocksy_render_archive_cards(); ?>

						<?php
						$wp_query = $original_query;
						wp_reset_postdata();
					endif;

				endforeach; ?>

			<?php else : ?>
				<p><?php esc_html_e( 'No people found.', 'spiritualist-alliance' ); ?></p>
			<?php endif; ?>

		</section>

		<?php get_sidebar(); ?>
	</div>

	<?php
}

get_footer();
