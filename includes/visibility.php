<?php
/**
 * Search visibility and small hardening:
 * - pages marked "_jimenez_noindex" stay out of search and the sitemap until they have real content;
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

add_filter( 'wp_robots', function ( $robots ) {
	if ( is_singular() && get_post_meta( get_queried_object_id(), '_jimenez_noindex', true ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type ) {
		$args['meta_query'] = array(
			'relation' => 'OR',
			array( 'key' => '_jimenez_noindex', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_jimenez_noindex', 'value' => '1', 'compare' => '!=' ),
		);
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
	$lines[] = '';
	$lines[] = '## More';
	foreach ( array( 'service-areas' => 'Service areas', 'cost-guide' => 'What affects the cost', 'faq' => 'FAQ', 'about' => 'About', 'contact' => 'Free estimate' ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			$lines[] = '- [' . $label . '](' . get_permalink( $page ) . ')';
		}
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo implode( "\n", $lines ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- plain text built from site data.
	exit;
}, 0 );
