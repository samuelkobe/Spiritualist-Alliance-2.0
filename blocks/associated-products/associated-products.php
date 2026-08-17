<?php
/**
 * Block template file: associated_products.php
 *
 * Event Associated Products Block Template.
 *
 * @param   array $block The block settings and attributes.
 * @param   string $content The block inner HTML (empty).
 * @param   bool $is_preview True during AJAX preview.
 * @param   (int|string) $post_id The post ID this block is saved to.
 */

// Create id attribute allowing for custom "anchor" value.
$id = 'associated_products-' . $block['id'];
if ( ! empty($block['anchor'] ) ) {
    $id = $block['anchor'];
}

// Create class attribute allowing for custom "className" and "align" values.
$classes = 'block-associated_products';
if ( ! empty( $block['className'] ) ) {
    $classes .= ' ' . $block['className'];
}
if ( ! empty( $block['align'] ) ) {
    $classes .= ' align' . $block['align'];
}
?>

<style type="text/css">
	<?php echo '#' . $id; ?> {
		/* Add styles that use ACF values here */
	}
</style>

<?php
// Check user login + role
$user = wp_get_current_user();
$is_member = false;

if ( is_user_logged_in() && ( in_array( 'administrator', $user->roles ) || in_array( 'active_member', $user->roles ) ) ) {
	$is_member = true;
}

// Pick the correct ACF field
$acf_field = $is_member ? 'associated_product' : 'associated_product_non_member';
$associated_products = get_field( $acf_field );

if ( $associated_products ) {
	foreach ( $associated_products as $product_post ) {
		$raw_product_meta = get_post_meta( $product_post->ID, 'product', true );

		if ( $raw_product_meta ) {
			$unserialized = maybe_unserialize( $raw_product_meta );

			if ( is_array( $unserialized ) && isset( $unserialized['checkout_permalink'] ) ) {
				$checkout_url = $unserialized['checkout_permalink'];

				echo '<div class="wp-block-buttons is-layout-flex wp-block-buttons-is-layout-flex">
					<div class="wp-block-button">
						<a class="wp-block-button__link has-black-color has-surecart-background-color has-text-color has-background has-link-color wp-element-button" href="' . esc_url( $checkout_url ) . '">
							Purchase Ticket
						</a>
					</div>
				</div>';
			} else {
				echo 'Checkout URL not found in product meta. Please reach out to the site administrator.';
			}
		} else {
			echo 'Product meta missing. Please reach out to the site administrator.';
		}
	}
} else {
	echo 'No product available at this time.';
}
?>
