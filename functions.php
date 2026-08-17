<?php

/*------------------------------------*\
  SureMembers — membership group IDs
  Add the numeric IDs of every SureMembers Access Group that should be treated
  as a full member. Find IDs in Dashboard → SureMembers → Access Groups
  (hover a row; the ID appears in the URL as ?id=X).
\*------------------------------------*/
define( 'SA_MEMBER_GROUP_IDS', [ 27892 ] );

/*------------------------------------*\
  SureMembers updater compat fix
  SureMembers adds itself to the update_plugins transient without the $plugin
  property (the plugin file path) that WordPress expects. This causes a
  stdClass::$plugin warning on the Add Plugins admin page. Patch it via the
  transient filter so the key is always present.
\*------------------------------------*/
add_filter( 'site_transient_update_plugins', function( $transient ) {
	if ( ! is_object( $transient ) ) return $transient;
	foreach ( [ 'no_update', 'response' ] as $list ) {
		if ( ! isset( $transient->$list ) ) continue;
		foreach ( $transient->$list as $key => $plugin ) {
			if ( is_object( $plugin ) && ! isset( $plugin->plugin ) ) {
				$transient->$list[ $key ]->plugin = $key;
			}
		}
	}
	return $transient;
} );

/*------------------------------------*\
  Disable comments site-wide
  Closes comments and pings on all post types, removes comment support,
  hides the Comments admin menu and admin bar node.
\*------------------------------------*/
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open',    '__return_false', 20 );

// Strip comment support from every registered post type.
add_action( 'init', function () {
	foreach ( get_post_types() as $post_type ) {
		if ( post_type_supports( $post_type, 'comments' ) ) {
			remove_post_type_support( $post_type, 'comments' );
			remove_post_type_support( $post_type, 'trackbacks' );
		}
	}
}, 100 );

// Hide Comments from the admin menu and admin bar.
add_action( 'admin_menu', function () {
	remove_menu_page( 'edit-comments.php' );
} );
add_action( 'admin_bar_menu', function ( $wp_admin_bar ) {
	$wp_admin_bar->remove_node( 'comments' );
}, 999 );

/*------------------------------------*\
  ACF CPT — Rewrite slug fix
  ACF stores the archive slug with a leading slash (e.g. "/services").
  WordPress builds the rewrite regex directly from that value, producing
  "/services/?$" which never matches because WP strips the leading slash
  from URLs before comparing. Strip it here before registration.
\*------------------------------------*/
add_filter( 'register_post_type_args', 'sa_fix_cpt_archive_slug', 5, 2 );

/*------------------------------------*\
  Media Focus Point — Blocksy hero focal point
  Blocksy's image pipeline (aspect ratio style + Blocksy_Attributes_Parser) overwrites
  any object-position injected via img_atts or wp_get_attachment_image_attributes.
  Output a targeted <style> in <head> instead — nothing in the pipeline can override it.
  Scoped to .ct-featured-image so it only affects the hero, not archive cards.
\*------------------------------------*/
add_action( 'wp_head', 'sa_hero_focal_point_css' );
function sa_hero_focal_point_css() {
	if ( ! is_singular() ) return;

	$attachment_id = get_post_thumbnail_id();
	if ( ! $attachment_id ) return;

	$focal = get_post_meta( $attachment_id, 'bg_pos_desktop', true );
	if ( empty( $focal ) || $focal === '50% 50%' ) return;

	echo '<style>.ct-featured-image .ct-media-container img { object-position: ' . esc_attr( $focal ) . ' !important; }</style>' . "\n";
}
function sa_fix_cpt_archive_slug( $args, $post_type ) {
	// ACF stores archive slugs with a leading slash — strip it for all CPTs.
	if ( isset( $args['has_archive'] ) && is_string( $args['has_archive'] ) ) {
		$args['has_archive'] = ltrim( $args['has_archive'], '/' );
	}

	// Person CPT — nest the archive and single posts under /about/
	// so the canonical URLs are /about/ministers-speakers/ and
	// /about/ministers-speakers/{name}/. Defined here (not in ACF admin)
	// so the URL structure is version-controlled alongside the theme.
	if ( $post_type === 'person' ) {
		$args['has_archive'] = 'about/ministers-speakers';
		$args['rewrite']     = [
			'slug'       => 'about/ministers-speakers',
			'with_front' => false,
		];
	}

	return $args;
}

/*------------------------------------*\
  ACF Options Pages
\*------------------------------------*/
add_action( 'acf/init', 'sa_register_options_pages' );
function sa_register_options_pages() {
	if ( ! function_exists( 'acf_add_options_page' ) ) return;
	acf_add_options_page( [
		'page_title' => 'Theme Settings',
		'menu_title' => 'Theme Settings',
		'menu_slug'  => 'sa-theme-settings',
		'capability' => 'edit_theme_options',
		'icon_url'   => 'dashicons-admin-generic',
		'position'   => 61,
		'redirect'   => false,
	] );
}

/*------------------------------------*\
  ACF JSON — Save & Load Point
  Stores field group JSON files in the child theme's acf-json directory
  so they're version-controlled alongside the theme code.
  After adding this, go to ACF > Field Groups and save each group to sync.
\*------------------------------------*/
add_filter( 'acf/settings/save_json', 'sa_acf_json_save_point' );
function sa_acf_json_save_point( $path ) {
	return get_stylesheet_directory() . '/acf-json';
}

add_filter( 'acf/settings/load_json', 'sa_acf_json_load_point' );
function sa_acf_json_load_point( $paths ) {
	$paths[] = get_stylesheet_directory() . '/acf-json';
	return $paths;
}

/*------------------------------------*\
  ACF Blocks
\*------------------------------------*/
add_action( 'init', 'sa_register_acf_blocks' );
function sa_register_acf_blocks() {
	register_block_type( __DIR__ . '/blocks/upcoming-events-loop' );
	register_block_type( __DIR__ . '/blocks/associated-products' );
	register_block_type( __DIR__ . '/blocks/service-groups-loop' );
	register_block_type( __DIR__ . '/blocks/people-loop' );
}

/*------------------------------------*\
  Editor Styles
  Loaded in the block editor only — disables accidental link clicks
  inside custom ACF block previews.
\*------------------------------------*/
add_action( 'enqueue_block_editor_assets', 'sa_enqueue_editor_styles' );
function sa_enqueue_editor_styles() {
	wp_enqueue_style(
		'sa-editor-styles',
		get_stylesheet_directory_uri() . '/assets/css/editor.css',
		array(),
		filemtime( get_stylesheet_directory() . '/assets/css/editor.css' )
	);
}

add_action( 'wp_enqueue_scripts', 'sa_child_enqueue_styles' );
function sa_child_enqueue_styles() {
	wp_enqueue_style(
		'blocksy-parent-style',
		get_template_directory_uri() . '/style.css'
	);
	wp_enqueue_style(
		'sa-child-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( 'blocksy-parent-style' ),
		filemtime( get_stylesheet_directory() . '/style.css' )
	);

	// Service archive — heading reveal script (only loaded on the service archive)
	if ( is_post_type_archive( 'service' ) ) {
		wp_enqueue_script(
			'sa-service-archive-reveal',
			get_stylesheet_directory_uri() . '/assets/js/service-archive-reveal.js',
			array(),
			filemtime( get_stylesheet_directory() . '/assets/js/service-archive-reveal.js' ),
			true
		);
	}

	// Single event — ACF details + top nav clone
	if ( is_singular( 'event' ) ) {
		wp_enqueue_style(
			'sa-single-event',
			get_stylesheet_directory_uri() . '/assets/css/single-event.css',
			array(),
			filemtime( get_stylesheet_directory() . '/assets/css/single-event.css' )
		);
		wp_enqueue_script(
			'sa-single-event-nav',
			get_stylesheet_directory_uri() . '/assets/js/single-event-nav.js',
			array(),
			filemtime( get_stylesheet_directory() . '/assets/js/single-event-nav.js' ),
			true // load in footer, after Blocksy has rendered the nav
		);
	}

	// Single service — upcoming events cards
	if ( is_singular( 'service' ) ) {
		wp_enqueue_style(
			'sa-single-service',
			get_stylesheet_directory_uri() . '/assets/css/single-service.css',
			array(),
			filemtime( get_stylesheet_directory() . '/assets/css/single-service.css' )
		);
	}

	// Amelia — auto-contrast badge text based on background luminance
	wp_enqueue_script(
		'sa-amelia-badge-contrast',
		get_stylesheet_directory_uri() . '/assets/js/amelia-badge-contrast.js',
		array(),
		filemtime( get_stylesheet_directory() . '/assets/js/amelia-badge-contrast.js' ),
		true
	);

	// Amelia — member-only event gate
	// Disables the "Book event" button for non-members on events tagged "members-only" in Amelia.
	// Members see no button (they receive the Zoom link by email).
	wp_enqueue_script(
		'sa-amelia-member-gate',
		get_stylesheet_directory_uri() . '/assets/js/amelia-member-gate.js',
		array(),
		filemtime( get_stylesheet_directory() . '/assets/js/amelia-member-gate.js' ),
		true
	);

	// Build member-only event name list: events tagged "members-only" in Amelia admin
	// Tags live in a separate table: {prefix}amelia_events_tags (columns: eventId, name)
	global $wpdb;
	$member_only_names = $wpdb->get_col( $wpdb->prepare(
		"SELECT DISTINCT e.name
		 FROM {$wpdb->prefix}amelia_events e
		 INNER JOIN {$wpdb->prefix}amelia_events_tags t ON t.eventId = e.id
		 WHERE t.name = %s",
		'members-only'
	) );

	// Check current user's membership via SureMembers
	$is_member = false;
	$group_ids  = defined( 'SA_MEMBER_GROUP_IDS' ) ? SA_MEMBER_GROUP_IDS : [];
	if ( is_user_logged_in() && ! empty( $group_ids )
		&& class_exists( '\SureMembersCore\Inc\Access_Groups' ) ) {
		$is_member = \SureMembersCore\Inc\Access_Groups::check_if_user_has_access( $group_ids );
	}

	wp_add_inline_script(
		'sa-amelia-member-gate',
		'window.saAmeliaGate = ' . wp_json_encode( [
			'isMember'        => $is_member,
			'isLoggedIn'      => is_user_logged_in(),
			'memberOnlyNames' => $member_only_names ?: [],
			'loginUrl'        => wp_login_url( get_permalink() ),
		] ) . ';',
		'before'
	);

	// Person archive — heading reveal script
	if ( is_post_type_archive( 'person' ) ) {
		wp_enqueue_script(
			'sa-people-archive-reveal',
			get_stylesheet_directory_uri() . '/assets/js/people-archive-reveal.js',
			array(),
			filemtime( get_stylesheet_directory() . '/assets/js/people-archive-reveal.js' ),
			true
		);
	}
}

/*------------------------------------*\
  Single Service — Upcoming events cards appended below post content
  Queries events with a matching related_service field, upcoming only.
\*------------------------------------*/
add_filter( 'the_content', 'sa_append_service_events' );
function sa_append_service_events( $content ) {
	if ( ! is_singular( 'service' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( ! post_type_exists( 'event' ) ) {
		return $content;
	}
	ob_start();
	get_template_part( 'template-parts/single-service-events' );
	return $content . ob_get_clean();
}

/*------------------------------------*\
  Single Event — ACF details split around post content:
  single-event-meta.php  → prepended before content (date/time + location)
  single-event-details.php → appended after content (ministers + guest speakers)
\*------------------------------------*/
add_filter( 'the_content', 'sa_append_event_details' );
function sa_append_event_details( $content ) {
	if ( ! is_singular( 'event' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	ob_start();
	get_template_part( 'template-parts/single-event-meta' );
	$meta = ob_get_clean();

	ob_start();
	get_template_part( 'template-parts/single-event-details' );
	$speakers = ob_get_clean();

	return $meta . $content . $speakers;
}

/*------------------------------------*\
  Single Person — role label + custom navigation
  Prepends the speaker type role(s) below the title and appends a custom
  post navigation that follows the same group/sort order as the archive page.
  Blocksy's default person navigation is hidden via style.css.
\*------------------------------------*/
add_filter( 'the_content', 'sa_single_person_additions' );
function sa_single_person_additions( $content ) {
	if ( ! is_singular( 'person' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	// Role label(s) above the content.
	$terms = get_the_terms( get_the_ID(), 'speaker-type' );
	$prepend = '';
	if ( $terms && ! is_wp_error( $terms ) ) {
		$role_names = implode( ', ', array_map( fn( $t ) => $t->name, $terms ) );
		$prepend = '<p class="sa-person-role-header">' . esc_html( $role_names ) . '</p>';
	}

	// Custom navigation.
	$nav = sa_build_person_navigation( get_the_ID() );

	return $prepend . $content . $nav;
}

/**
 * Returns a flat ordered array of published person IDs matching the same
 * group + sort logic used by archive-person.php. Cached per request.
 */
function sa_get_ordered_person_ids() {
	static $cache = null;
	if ( $cache !== null ) return $cache;

	$order_rows = get_field( 'speaker_type_order', 'option' );
	$speaker_type_order = ! empty( $order_rows )
		? array_values( array_filter( array_map( function ( $r ) {
			$t = $r['speaker_type'] ?? null;
			return ( $t && is_object( $t ) ) ? $t->slug : null;
		}, $order_rows ) ) )
		: [ 'minister', 'student', 'chairperson', 'speaker', 'guest-speaker' ];

	$query = new WP_Query( [
		'post_type'      => 'person',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'post_status'    => 'publish',
	] );

	$groups = [];
	while ( $query->have_posts() ) {
		$query->the_post();
		global $post;

		$terms = get_the_terms( $post->ID, 'speaker-type' );
		if ( empty( $terms ) || is_wp_error( $terms ) ) continue;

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
		if ( ! $primary ) $primary = $terms[0];

		if ( ! isset( $groups[ $primary->slug ] ) ) {
			$groups[ $primary->slug ] = [ 'term' => $primary, 'posts' => [] ];
		}
		$groups[ $primary->slug ]['posts'][] = clone $post;
	}
	wp_reset_postdata();

	uksort( $groups, function ( $a, $b ) use ( $speaker_type_order ) {
		$pa = ( ( $i = array_search( $a, $speaker_type_order ) ) !== false ) ? $i : PHP_INT_MAX;
		$pb = ( ( $i = array_search( $b, $speaker_type_order ) ) !== false ) ? $i : PHP_INT_MAX;
		if ( $pa === PHP_INT_MAX && $pb === PHP_INT_MAX ) return strcmp( $a, $b );
		return $pa - $pb;
	} );

	$ids = [];
	foreach ( $groups as $group_data ) {
		$posts = $group_data['posts'];
		usort( $posts, function ( $a, $b ) {
			$a_head = (bool) get_post_meta( $a->ID, 'is_head_minister', true );
			$b_head = (bool) get_post_meta( $b->ID, 'is_head_minister', true );
			if ( $a_head !== $b_head ) return $a_head ? -1 : 1;

			$a_order = get_post_meta( $a->ID, 'display_order', true );
			$b_order = get_post_meta( $b->ID, 'display_order', true );
			$a_has   = ( $a_order !== '' && $a_order !== false );
			$b_has   = ( $b_order !== '' && $b_order !== false );
			if ( $a_has && ! $b_has ) return -1;
			if ( ! $a_has && $b_has ) return 1;
			if ( $a_has && $b_has && ( $diff = (int) $a_order - (int) $b_order ) !== 0 ) return $diff;
			return strcmp( $a->post_title, $b->post_title );
		} );
		foreach ( $posts as $p ) $ids[] = $p->ID;
	}

	return $cache = $ids;
}

/**
 * Builds a Blocksy-compatible post navigation for persons using the archive
 * order. The label shows the adjacent person's primary speaker type.
 */
function sa_build_person_navigation( $post_id ) {
	$ids     = sa_get_ordered_person_ids();
	$current = array_search( $post_id, $ids );
	if ( $current === false ) return '';

	$prev_id = isset( $ids[ $current - 1 ] ) ? $ids[ $current - 1 ] : null;
	$next_id = isset( $ids[ $current + 1 ] ) ? $ids[ $current + 1 ] : null;
	if ( ! $prev_id && ! $next_id ) return '';

	$arrow_l = '<svg width="20px" height="15px" viewBox="0 0 20 15" fill="#ffffff"><polygon points="0,7.5 5.5,13 6.4,12.1 2.4,8.1 20,8.1 20,6.9 2.4,6.9 6.4,2.9 5.5,2 "></polygon></svg>';
	$arrow_r = '<svg width="20px" height="15px" viewBox="0 0 20 15" fill="#ffffff"><polygon points="14.5,2 13.6,2.9 17.6,6.9 0,6.9 0,8.1 17.6,8.1 13.6,12.1 14.5,13 20,7.5 "></polygon></svg>';

	$html = '<nav class="post-navigation is-width-constrained sa-person-navigation">';

	if ( $prev_id ) {
		$prev_terms = get_the_terms( $prev_id, 'speaker-type' );
		$prev_type  = ( $prev_terms && ! is_wp_error( $prev_terms ) ) ? $prev_terms[0]->name : 'Person';
		$prev_thumb = get_the_post_thumbnail( $prev_id, 'thumbnail' );
		$html .= '<a href="' . esc_url( get_permalink( $prev_id ) ) . '" class="nav-item-prev">';
		if ( $prev_thumb ) {
			$html .= '<figure class="ct-media-container">' . $prev_thumb . $arrow_l . '</figure>';
		}
		$html .= '<div class="item-content">';
		$html .= '<span class="item-label">Previous <span>' . esc_html( $prev_type ) . '</span></span>';
		$html .= '<span class="item-title ct-hidden-sm">' . esc_html( get_the_title( $prev_id ) ) . '</span>';
		$html .= '</div></a>';
	}

	if ( $next_id ) {
		$next_terms = get_the_terms( $next_id, 'speaker-type' );
		$next_type  = ( $next_terms && ! is_wp_error( $next_terms ) ) ? $next_terms[0]->name : 'Person';
		$next_thumb = get_the_post_thumbnail( $next_id, 'thumbnail' );
		$html .= '<a href="' . esc_url( get_permalink( $next_id ) ) . '" class="nav-item-next">';
		$html .= '<div class="item-content">';
		$html .= '<span class="item-label">Next <span>' . esc_html( $next_type ) . '</span></span>';
		$html .= '<span class="item-title ct-hidden-sm">' . esc_html( get_the_title( $next_id ) ) . '</span>';
		$html .= '</div>';
		if ( $next_thumb ) {
			$html .= '<figure class="ct-media-container">' . $next_thumb . $arrow_r . '</figure>';
		}
		$html .= '</a>';
	}

	$html .= '</nav>';
	return $html;
}

/*------------------------------------*\
  Person name prefix & suffix
  Prepends/appends optional honorific and post-nominal letters to a person's
  name everywhere it is rendered (archive cards, People Loop block, single
  pages, event speaker cards). Uses get_post_meta directly to keep the filter
  lightweight. Admin list tables are intentionally excluded.
\*------------------------------------*/
add_filter( 'the_title', 'sa_person_name_affixes', 10, 2 );
function sa_person_name_affixes( $title, $post_id ) {
	if ( get_post_type( $post_id ) !== 'person' ) return $title;
	$prefix = get_post_meta( $post_id, 'name_prefix', true );
	$suffix = get_post_meta( $post_id, 'name_suffix', true );
	if ( $prefix ) $title = $prefix . ' ' . $title;
	if ( $suffix ) $title = $title . ' ' . $suffix;
	return $title;
}

/*------------------------------------*\
  Minister of the Church — role label override
  When a minister has the is_head_minister flag set, swap their displayed
  speaker-type term name to "Minister of the Church" everywhere on the site
  (Blocksy archive cards, People Loop block, single pages) without touching
  the actual taxonomy term or moving them out of the Minister group.
\*------------------------------------*/
add_filter( 'get_the_terms', 'sa_head_minister_label', 10, 3 );
function sa_head_minister_label( $terms, $post_id, $taxonomy ) {
	if ( $taxonomy !== 'speaker-type' || ! $terms || is_wp_error( $terms ) ) {
		return $terms;
	}

	// Use get_post_meta directly — avoids ACF overhead inside a frequent filter.
	if ( ! get_post_meta( $post_id, 'is_head_minister', true ) ) {
		return $terms;
	}

	foreach ( $terms as $i => $term ) {
		if ( $term->slug === 'minister' ) {
			// Clone so we don't mutate the shared object in WordPress's term cache.
			$terms[ $i ]       = clone $term;
			$terms[ $i ]->name = 'Minister of the Church';
		}
	}

	return $terms;
}

/*------------------------------------*\
  Admin Columns — Speaker Types taxonomy
  Adds a "Ministers & Speakers Page" column to the Speaker Type term list.
\*------------------------------------*/
add_filter( 'manage_edit-speaker-type_columns', 'sa_speaker_type_columns' );
function sa_speaker_type_columns( $columns ) {
	$columns['show_on_archive'] = 'Visible on Ministers & Speakers Page';
	return $columns;
}

add_filter( 'manage_speaker-type_custom_column', 'sa_speaker_type_column_content', 10, 3 );
function sa_speaker_type_column_content( $content, $column, $term_id ) {
	if ( $column !== 'show_on_archive' ) return $content;

	$term     = get_term( $term_id, 'speaker-type' );
	$show     = get_field( 'show_on_archive', $term );
	$visible  = ( $show === null || $show );

	if ( $visible ) {
		return '<span style="color:#46b450;font-size:18px;" title="Visible">&#10003;</span>';
	}
	return '<span style="color:#dc3232;font-size:18px;" title="Hidden">&#10007;</span>';
}

/*------------------------------------*\
  Admin Columns — Events
  Adds an "Event's Date(s)" column after Title on the Events list screen.
  Shows start date (+ end date if multi-day), then start/end time on a second line.
\*------------------------------------*/
add_filter( 'manage_event_posts_columns', 'sa_event_admin_columns' );
function sa_event_admin_columns( $columns ) {
	$new = [];
	foreach ( $columns as $key => $value ) {
		$new[ $key ] = $value;
		if ( $key === 'title' ) {
			$new['event_dates'] = "Event's Date(s)";
		}
	}
	unset( $new['date'] ); // remove the default WordPress date column
	return $new;
}

add_action( 'manage_event_posts_custom_column', 'sa_event_admin_column_content' );
function sa_event_admin_column_content( $column ) {
	global $post;
	if ( $column !== 'event_dates' ) return;

	$start_date = get_field( 'start_date', $post->ID );
	$end_date   = get_field( 'end_date',   $post->ID );
	$start_time = get_field( 'start_time', $post->ID );
	$end_time   = get_field( 'end_time',   $post->ID );

	if ( ! $start_date ) {
		echo '—';
		return;
	}

	// Date line — show range only if end date differs from start date
	if ( $end_date && $end_date !== $start_date ) {
		echo esc_html( $start_date ) . ' – ' . esc_html( $end_date );
	} else {
		echo esc_html( $start_date );
	}

	// Time line
	if ( $start_time ) {
		echo '<br><span style="color:#666">';
		echo esc_html( $start_time );
		if ( $end_time ) {
			echo ' – ' . esc_html( $end_time );
		}
		echo '</span>';
	}
}

// Make the column sortable by start_date
add_filter( 'manage_edit-event_sortable_columns', 'sa_event_sortable_columns' );
function sa_event_sortable_columns( $columns ) {
	$columns['event_dates'] = 'start_date';
	return $columns;
}

/*------------------------------------*\
  Admin Event Views — Upcoming / Archived / All
  Adds "Upcoming" (default) and "Archived Events" tabs to the Events list screen.
  "Upcoming" is active whenever no explicit date filter is set.
\*------------------------------------*/

/**
 * Returns the active date filter for the current admin events screen.
 * Defaults to 'upcoming' when nothing is set.
 */
function sa_get_event_date_filter() {
	// If a WordPress status filter (Published, Draft, etc.) is active,
	// or if the user explicitly requested 'all', don't apply a date filter.
	if ( isset( $_GET['post_status'] ) ) return 'none';
	return isset( $_GET['event_date_filter'] ) ? sanitize_key( $_GET['event_date_filter'] ) : 'upcoming';
}

add_filter( 'views_edit-event', 'sa_event_admin_views' );
function sa_event_admin_views( $views ) {
	global $wpdb;

	// ACF date picker stores values as Ymd (e.g. 20260611) — use that format for correct string comparison
	$today_ymd     = date( 'Ymd' );
	$base_url      = admin_url( 'edit.php?post_type=event' );
	$active_filter = sa_get_event_date_filter();

	// Count upcoming (start_date >= today, published)
	$upcoming_count = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(DISTINCT pm.post_id)
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = 'start_date'
		   AND pm.meta_value >= %s
		   AND p.post_type = 'event'
		   AND p.post_status = 'publish'",
		$today_ymd
	) );

	// Count archived (start_date < today, published)
	$archived_count = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(DISTINCT pm.post_id)
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = 'start_date'
		   AND pm.meta_value < %s
		   AND p.post_type = 'event'
		   AND p.post_status = 'publish'",
		$today_ymd
	) );

	// Upcoming tab
	$views['upcoming'] = sprintf(
		'<a href="%s"%s>Upcoming <span class="count">(%d)</span></a>',
		esc_url( add_query_arg( 'event_date_filter', 'upcoming', $base_url ) ),
		$active_filter === 'upcoming' ? ' class="current" aria-current="page"' : '',
		$upcoming_count
	);

	// Archived tab
	$views['archived'] = sprintf(
		'<a href="%s"%s>Archived <span class="count">(%d)</span></a>',
		esc_url( add_query_arg( 'event_date_filter', 'archived', $base_url ) ),
		$active_filter === 'archived' ? ' class="current" aria-current="page"' : '',
		$archived_count
	);

	// Remove "current" from the "All" tab when Upcoming is the default active view
	if ( $active_filter === 'upcoming' && isset( $views['all'] ) ) {
		$views['all'] = str_replace( array( ' class="current"', ' aria-current="page"' ), '', $views['all'] );
		// Re-link "All" to explicitly clear the date filter
		$views['all'] = preg_replace(
			'/href="[^"]*"/',
			'href="' . esc_url( add_query_arg( 'event_date_filter', 'all', $base_url ) ) . '"',
			$views['all']
		);
	}

	return $views;
}

add_action( 'pre_get_posts', 'sa_event_admin_query', 1 );
function sa_event_admin_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) return;
	if ( $query->get( 'post_type' ) !== 'event' ) return;

	$today  = date( 'Y-m-d' );
	$filter = sa_get_event_date_filter();

	// Handle column sort clicks
	if ( $query->get( 'orderby' ) === 'start_date' ) {
		$query->set( 'meta_key', 'start_date' );
		$query->set( 'orderby', 'meta_value' );
	}

	if ( $filter === 'upcoming' ) {
		$query->set( 'meta_key', 'start_date' );
		$query->set( 'orderby', 'meta_value' );
		$query->set( 'order', 'ASC' );
		$query->set( 'meta_query', array(
			array(
				'key'     => 'start_date',
				'value'   => $today,
				'compare' => '>=',
				'type'    => 'DATE',
			),
		) );
	} elseif ( $filter === 'archived' ) {
		$query->set( 'meta_key', 'start_date' );
		$query->set( 'orderby', 'meta_value' );
		$query->set( 'order', 'DESC' );
		$query->set( 'meta_query', array(
			array(
				'key'     => 'start_date',
				'value'   => $today,
				'compare' => '<',
				'type'    => 'DATE',
			),
		) );
	}
	// 'all' and 'none' — no date meta_query applied
}

/*------------------------------------*\
  Front-end Event Filtering & Ordering
  Hides events whose start_date was more than 24 hours ago on the front end.
  Sorts remaining events ascending by start_date.
  Skips single event pages and admin.
\*------------------------------------*/
add_action( 'pre_get_posts', 'sa_event_frontend_query' );
function sa_event_frontend_query( $query ) {
	if ( is_admin() || is_single() || ! $query->is_main_query() ) return;
	if ( $query->get( 'post_type' ) !== 'event' && ! $query->is_post_type_archive( 'event' ) ) return;

	// Keep event visible until the day after its start date (~24 hr grace period)
	$cutoff = date( 'Y-m-d', strtotime( '-1 day' ) );

	$query->set( 'meta_key', 'start_date' );
	$query->set( 'orderby', 'meta_value' );
	$query->set( 'order', 'ASC' );
	$query->set( 'meta_query', array(
		array(
			'key'     => 'start_date',
			'value'   => $cutoff,
			'compare' => '>=',
			'type'    => 'DATE',
		),
	) );
}

/*------------------------------------*\
  Archive Titles
  1. Service CPT archive — removes "Archive:" prefix, shows just "Services"
  2. Service Group taxonomy — removes "Service Group" label, shows just the term name
\*------------------------------------*/
add_filter( 'get_the_archive_title', 'sa_clean_archive_titles', 20 );
function sa_clean_archive_titles( $title ) {
	if ( is_post_type_archive( 'service' ) ) {
		return post_type_archive_title( '', false );
	}
	if ( is_post_type_archive( 'person' ) ) {
		return post_type_archive_title( '', false );
	}
	if ( is_tax( 'service-group' ) ) {
		return single_term_title( '', false );
	}
	return $title;
}
