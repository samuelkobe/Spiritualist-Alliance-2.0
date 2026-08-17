<?php
/**
 * Template for the Service CPT archive.
 *
 * Groups services by the service-group taxonomy, rendering a heading per group
 * and using Blocksy's own blocksy_render_archive_cards() for each group so
 * that all theme card styles, grid layout, and data attributes are preserved.
 *
 * @package Spiritualist Alliance 2.0
 */

get_header();

if (
	! function_exists( 'elementor_theme_do_location' )
	||
	! elementor_theme_do_location( 'archive' )
) {

	/**
	 * Note to code reviewers: blocksy_output_hero_section() escapes internally.
	 */
	echo blocksy_output_hero_section( [ 'type' => 'type-2' ] );

	?>

	<div class="ct-container" <?php echo wp_kses_post( blocksy_sidebar_position_attr() ); ?> <?php echo blocksy_get_v_spacing(); ?>>
		<section>

			<?php echo blocksy_output_hero_section( [ 'type' => 'type-1' ] ); ?>

			<?php
			$groups = get_terms( [
				'taxonomy'   => 'service-group',
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			] );

			if ( ! is_wp_error( $groups ) && ! empty( $groups ) ) :

				foreach ( $groups as $group ) :

					$group_query = new WP_Query( [
						'post_type'      => 'service',
						'posts_per_page' => -1,
						'tax_query'      => [ [
							'taxonomy' => 'service-group',
							'field'    => 'term_id',
							'terms'    => $group->term_id,
						] ],
					] );

					if ( $group_query->have_posts() ) :

						// Temporarily swap the global query so Blocksy's renderer
						// picks up this group's posts with its own card styles.
						global $wp_query;
						$original_query = $wp_query;
						$wp_query       = $group_query;
						?>

						<h2 class="sa-service-group-heading" data-reveal="bottom:no"><?php echo esc_html( $group->name ); ?></h2>
						<?php echo blocksy_render_archive_cards(); ?>

						<?php
						$wp_query = $original_query;
						wp_reset_postdata();

					endif;

				endforeach;

			else :
				?>
				<p><?php esc_html_e( 'No services found.', 'spiritualist-alliance' ); ?></p>
				<?php
			endif;
			?>

		</section>

		<?php get_sidebar(); ?>
	</div>

	<?php
}

get_footer();
