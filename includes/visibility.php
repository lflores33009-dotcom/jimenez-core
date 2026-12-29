<?php
/**
 * Search visibility and small hardening:
 * - pages marked "_jimenez_noindex" stay out of search and the sitemap until they have real content;
 * - town x service pages stay out of search until a finished project in that town is published;
 * - /llms.txt gives AI assistants a plain-text summary of the business;
 * - author archives and the public user list no longer reveal the admin username.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

register_post_meta( 'page', '_jimenez_noindex', array(
	'type'          => 'boolean',
	'single'        => true,
	'show_in_rest'  => true,
	'auth_callback' => function () {
		return current_user_can( 'edit_pages' );
	},
) );

/* A switch in the page editor sidebar, so the field can be changed without custom fields. */
add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'page' !== $screen->post_type ) {
		return;
	}
	wp_enqueue_script(
		'jimenez-page-visibility',
		plugins_url( 'assets/page-visibility.js', JIMENEZ_CORE_DIR . '/jimenez-core.php' ),
		array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data' ),
		JIMENEZ_CORE_VERSION,
		true
	);
} );

/**
 * Lower-case town names from published projects, with "Township", "Twp" and the like removed.
 *
 * @return string[]
 */
function jimenez_project_towns() {
	static $towns = null;
	if ( null === $towns ) {
		$towns = array();
		if ( defined( 'JIMENEZ_PROJECT' ) ) {
			$ids = get_posts( array(
				'post_type'      => JIMENEZ_PROJECT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			) );
			foreach ( $ids as $id ) {
				$town = jimenez_town_key( (string) get_post_meta( $id, '_js_project_town', true ) );
				if ( '' !== $town ) {
					$towns[] = $town;
				}
			}
		}
	}
	return $towns;
}

/** "Washington Township" and "Washington Twp" both become "washington". */
function jimenez_town_key( $name ) {
	$name = strtolower( trim( $name ) );
	$name = preg_replace( '/\b(township|twp\.?|city|borough|boro|nj|new jersey)\b/', ' ', $name );
	return trim( preg_replace( '/[^a-z ]+/', ' ', preg_replace( '/\s+/', ' ', $name ) ) );
}

/**
 * Town x service pages (they carry _jimenez_area and _jimenez_service) read almost the same from town to town.
 * Each stays out of search until a published project names its town; then it has real local work to show.
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function jimenez_page_is_gated( $post_id ) {
	$area = (string) get_post_meta( $post_id, '_jimenez_area', true );
	if ( '' === $area || ! get_post_meta( $post_id, '_jimenez_service', true ) ) {
		return false;
	}
	if ( ! apply_filters( 'jimenez_gate_town_pages', true, $post_id ) ) {
		return false;
	}
	$parts = array_filter( array_map( 'jimenez_town_key', preg_split( '/\s*(?:,|&|\band\b)\s*/i', $area ) ) );
	foreach ( jimenez_project_towns() as $town ) {
		foreach ( $parts as $part ) {
			if ( false !== strpos( $town, $part ) || false !== strpos( $part, $town ) ) {
				return false;
			}
		}
	}
	return true;
}

/** IDs of town x service pages that are still gated. */
function jimenez_gated_page_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$pages = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_jimenez_area', // phpcs:ignore WordPress.DB.SlowDBQuery
		) );
		$ids = array_values( array_filter( array_map( 'intval', $pages ), 'jimenez_page_is_gated' ) );
	}
	return $ids;
}

/* A project going live or coming down can open or close a town page: refresh Yoast's sitemap. */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( defined( 'JIMENEZ_PROJECT' ) && JIMENEZ_PROJECT === $post->post_type && ( 'publish' === $new || 'publish' === $old )
		&& class_exists( 'WPSEO_Sitemaps_Cache' ) && method_exists( 'WPSEO_Sitemaps_Cache', 'clear' ) ) {
		WPSEO_Sitemaps_Cache::clear();
	}
}, 10, 3 );

/**
 * True if a page stays out of search: marked hidden, a gated town x service page, or under a hidden page
 * (a town hub waiting for details hides every page below it, whatever the page's own settings say).
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function jimenez_page_hidden( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		return false;
	}
	if ( get_post_meta( $post_id, '_jimenez_noindex', true ) ) {
		return true;
	}
	if ( 'page' !== get_post_type( $post_id ) ) {
		return false;
	}
	if ( jimenez_page_is_gated( $post_id ) ) {
		return true;
	}
	foreach ( get_post_ancestors( $post_id ) as $ancestor ) {
		if ( get_post_meta( $ancestor, '_jimenez_noindex', true ) ) {
			return true;
		}
	}
	return false;
}

/*
 * A town x service page that is still waiting for its first project says little that the town page doesn't.
 * Visitors go to the town page until then. 301, so Google hands the old page's ranking to the town page;
 * it does not do that for a 302. A page that comes back later answers normally and gets indexed again.
 * Editors still see it.
 */
add_action( 'template_redirect', function () {
	if ( ! is_page() || is_preview() || current_user_can( 'edit_pages' ) ) {
		return;
	}
	$id     = get_queried_object_id();
	$parent = (int) wp_get_post_parent_id( $id );
	if ( $parent && 'publish' === get_post_status( $parent ) && jimenez_page_is_gated( $id ) ) {
		wp_safe_redirect( get_permalink( $parent ), 301 );
		exit;
	}
} );

/* Links to a waiting page lead straight to its town page, or to the form when the reader is already there. */
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || current_user_can( 'edit_pages' ) || false === strpos( $content, '/service-areas/' ) ) {
		return $content;
	}
	$current = (int) get_queried_object_id();
	return preg_replace_callback( '#href="(?:' . preg_quote( untrailingslashit( home_url() ), '#' ) . ')?/(service-areas/[a-z0-9-]+/[a-z0-9-]+)/?"#', function ( $m ) use ( $current ) {
		$page = get_page_by_path( $m[1] );
		if ( ! $page || ! $page->post_parent || 'publish' !== get_post_status( $page->post_parent ) || ! jimenez_page_is_gated( $page->ID ) ) {
			return $m[0];
		}
		return 'href="' . ( (int) $page->post_parent === $current ? '#estimate' : esc_url( get_permalink( $page->post_parent ) ) ) . '"';
	}, $content );
}, 20 );

/** IDs of published pages that sit under a hidden page. */
function jimenez_hidden_child_page_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array();
		foreach ( jimenez_noindex_page_ids() as $parent ) {
			$ids = array_merge( $ids, array_map( 'intval', wp_list_pluck( get_pages( array( 'child_of' => $parent, 'post_status' => 'publish' ) ), 'ID' ) ) );
		}
		$ids = array_values( array_unique( $ids ) );
	}
	return $ids;
}

add_filter( 'wp_robots', function ( $robots ) {
	if ( is_singular() && jimenez_page_hidden( get_queried_object_id() ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );

/* Yoast builds its own robots value; a page's "allow in search" setting there must not reopen a hidden page. */
add_filter( 'wpseo_robots_array', function ( $robots ) {
	if ( is_singular() && jimenez_page_hidden( get_queried_object_id() ) ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}
	return $robots;
} );

/* A blog category with fewer than 3 posts is a thin list page: keep it out of search until it grows. */
function jimenez_thin_category( $term = null ) {
	$term = $term ? $term : ( is_category() ? get_queried_object() : null );
	return $term instanceof WP_Term && 'category' === $term->taxonomy && (int) $term->count < 3;
}
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_category() && ! is_paged() && jimenez_thin_category() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );
add_filter( 'wpseo_robots_array', function ( $robots ) {
	if ( is_category() && jimenez_thin_category() ) {
		$robots['index'] = 'noindex';
	}
	return $robots;
} );
add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', function ( $ids ) {
	$thin = get_terms( array( 'taxonomy' => 'category', 'hide_empty' => false, 'fields' => 'ids' ) );
	$thin = is_array( $thin ) ? array_filter( $thin, function ( $id ) {
		return jimenez_thin_category( get_term( $id, 'category' ) );
	} ) : array();
	return array_values( array_unique( array_merge( (array) $ids, array_map( 'intval', $thin ) ) ) );
} );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type ) {
		$args['meta_query'] = array(
			'relation' => 'OR',
			array( 'key' => '_jimenez_noindex', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_jimenez_noindex', 'value' => '1', 'compare' => '!=' ),
		);
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), jimenez_gated_page_ids(), jimenez_hidden_child_page_ids() );
	}
	return $args;
}, 10, 2 );

/* No user sitemap, no author archives, no public user list. */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );

add_action( 'template_redirect', function () {
	if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- read-only check.
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );

/* /review: a short address to give customers, sent on to the Google review form once review_url is set. */
add_action( 'parse_request', function () {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	$b    = jimenez_business();
	if ( in_array( $path, array( 'review', 'resena', 'reviews' ), true ) && ! empty( $b['review_url'] ) ) {
		nocache_headers();
		wp_redirect( esc_url_raw( $b['review_url'] ), 302, 'Jimenez Scapez' ); // phpcs:ignore WordPress.Security.SafeRedirect -- the owner's own Google link.
		exit;
	}
}, 0 );

/* /llms.txt: a plain summary for AI assistants. Built from the same facts as the schema. */
add_action( 'parse_request', function ( $wp ) {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	if ( 'llms.txt' !== $path ) {
		return;
	}
	$b     = jimenez_business();
	$home  = home_url( '/' );
	$lines = array(
		'# ' . $b['name'],
		'',
		'> Landscape design and build company in ' . $b['locality'] . ', ' . $b['region'] . ', run by ' . $b['owner'] . '. Serves ' . implode( ', ', $b['counties'] ) . ', New Jersey. The owner is on site for every job. English and Spanish.',
		'',
		'- Phone: ' . $b['phone'],
		'- Email: ' . $b['email'],
		'- Hours: Monday to Friday, 7am to 5pm',
		'- Estimates: free site visit and written quote, no obligation. Prices are not published because every yard is different.',
		'- Process: call or send the form, free site visit, design, written quote, build.',
		'',
		'## Services',
	);
	foreach ( $b['services'] as $slug => $name ) {
		$page = get_page_by_path( 'services/' . $slug );
		if ( $page && 'publish' === $page->post_status && ! get_post_meta( $page->ID, '_jimenez_noindex', true ) ) {
			$lines[] = '- [' . $name . '](' . get_permalink( $page ) . '): ' . jimenez_page_description( $page );
		}
	}
	if ( function_exists( 'jimenez_area_pages' ) ) {
		foreach ( jimenez_area_pages() as $path => $d ) {
			$page = 'services' === $d['parent'] && ! isset( $b['services'][ basename( $path ) ] ) ? get_page_by_path( $path ) : null;
			if ( $page && 'publish' === $page->post_status && ! get_post_meta( $page->ID, '_jimenez_noindex', true ) ) {
				$lines[] = '- [' . $d['title'] . '](' . get_permalink( $page ) . '): ' . jimenez_page_description( $page );
			}
		}
	}
	$areas_page = get_page_by_path( 'service-areas' );
	if ( $areas_page ) {
		$area_lines = array();
		foreach ( get_pages( array( 'parent' => $areas_page->ID, 'sort_column' => 'menu_order,post_title' ) ) as $page ) {
			if ( jimenez_page_hidden( $page->ID ) ) {
				continue;
			}
			$area_lines[] = '- [' . get_the_title( $page ) . '](' . get_permalink( $page ) . '): ' . jimenez_page_description( $page );
		}
		if ( $area_lines ) {
			$lines[] = '';
			$lines[] = '## Service areas';
			$lines   = array_merge( $lines, $area_lines );
		}
	}
	$lines[] = '';
	$lines[] = '## More';
	foreach ( array( 'service-areas' => 'Service areas', 'projects' => 'Projects', 'cost-guide' => 'What affects the cost', 'faq' => 'FAQ', 'about' => 'About', 'contact' => 'Free estimate' ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$lines[] = '- [' . $label . '](' . get_permalink( $page ) . ')';
		}
	}
	if ( function_exists( 'jimenez_spanish_page' ) && jimenez_spanish_page() ) {
		$lines[] = '- [En español](' . get_permalink( jimenez_spanish_page() ) . ')';
	}
	if ( ! empty( $b['hic'] ) ) {
		$lines[] = '';
		$lines[] = 'New Jersey Home Improvement Contractor registration: ' . $b['hic'] . '. Insured.';
	}
	if ( ! empty( $b['profile_url'] ) ) {
		$lines[] = 'Google Business Profile: ' . $b['profile_url'];
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo implode( "\n", $lines ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- plain text built from site data.
	exit;
}, 0 );

/**
 * On service pages, a link to a town page that is still hidden from search goes to that town's main page instead,
 * so the link helps a page Google can show. The stored text is not changed: once a project opens the town page,
 * its own link comes back. If the town's main page is hidden too, the link stays as it is.
 */
add_filter( 'the_content', function ( $content ) {
	$page = get_post();
	if ( ! $page || 'page' !== $page->post_type || ! $page->post_parent || 'services' !== get_post_field( 'post_name', $page->post_parent ) ) {
		return $content;
	}
	return preg_replace_callback( '#href="(?:' . preg_quote( untrailingslashit( home_url() ), '#' ) . ')?/service-areas/([a-z0-9-]+)/([a-z0-9-]+)/"#', function ( $m ) {
		$child = get_page_by_path( "service-areas/{$m[1]}/{$m[2]}" );
		$hub   = get_page_by_path( "service-areas/{$m[1]}" );
		if ( ! $child || ! $hub || 'publish' !== $hub->post_status || ! jimenez_page_hidden( $child->ID ) || jimenez_page_hidden( $hub->ID ) ) {
			return $m[0];
		}
		return 'href="/service-areas/' . $m[1] . '/"';
	}, $content );
}, 20 );
