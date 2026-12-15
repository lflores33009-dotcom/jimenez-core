<?php
/**
 * IndexNow: tells Bing (and the other IndexNow engines) the moment a page is published or changed.
 * Bing's index is what ChatGPT search and Copilot read, so new pages reach them in days, not weeks.
 * Google does not use IndexNow; it finds changes through the sitemap and Search Console.
 *
 * Only runs on the live site: never on localhost or a test copy.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The site's IndexNow key, created once. */
function jimenez_indexnow_key() {
	$key = (string) get_option( 'jimenez_indexnow_key', '' );
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $key ) ) {
		$key = bin2hex( random_bytes( 16 ) );
		update_option( 'jimenez_indexnow_key', $key, true );
	}
	return $key;
}

/** True on the public site, false on localhost, test domains and staging. */
function jimenez_indexnow_enabled() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$live = $host && false !== strpos( $host, '.' ) && ! filter_var( $host, FILTER_VALIDATE_IP )
		&& ! preg_match( '/(\.local|\.test|\.localhost|\.invalid|\.example)$/', $host )
		&& 'production' === wp_get_environment_type()
		&& '0' !== (string) get_option( 'blog_public', '1' );
	return (bool) apply_filters( 'jimenez_indexnow_enabled', $live );
}

/* The key file search engines fetch to confirm the site owns the key: /<key>.txt */
add_action( 'parse_request', function () {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	if ( ! preg_match( '/^[a-f0-9]{32}\.txt$/', $path ) ) {
		return;
	}
	$key = (string) get_option( 'jimenez_indexnow_key', '' );
	if ( '' === $key || $path !== $key . '.txt' ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	echo $key; // phpcs:ignore WordPress.Security.EscapeOutput -- 32 hex characters.
	exit;
}, 0 );

/**
 * Send URLs to IndexNow (one request, up to 10,000 URLs). Fire-and-forget.
 *
 * @param string[] $urls Absolute URLs on this site.
 * @return bool True if a request was sent.
 */
function jimenez_indexnow_submit( $urls ) {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$urls = array_values( array_unique( array_filter( (array) $urls, function ( $url ) use ( $host ) {
		return is_string( $url ) && wp_parse_url( $url, PHP_URL_HOST ) === $host;
	} ) ) );
	if ( ! $urls || ! jimenez_indexnow_enabled() ) {
		return false;
	}
	$key = jimenez_indexnow_key();
	wp_remote_post( 'https://api.indexnow.org/indexnow', array(
		'blocking' => false,
		'timeout'  => 5,
		'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
		'body'     => wp_json_encode( array(
			'host'        => $host,
			'key'         => $key,
			'keyLocation' => home_url( '/' . $key . '.txt' ),
			'urlList'     => array_slice( $urls, 0, 10000 ),
		) ),
	) );
	update_option( 'jimenez_indexnow_last', array( 'time' => time(), 'count' => count( $urls ) ), false );
	return true;
}

/**
 * True if a published post or page should be in search (not hidden, not gated, not a hidden hub's child).
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function jimenez_is_public_url( $post ) {
	if ( ! $post || 'publish' !== $post->post_status || ! empty( $post->post_password ) ) {
		return false;
	}
	$type = get_post_type_object( $post->post_type );
	if ( ! $type || ! $type->public || 'attachment' === $post->post_type ) {
		return false;
	}
	return ! ( function_exists( 'jimenez_page_hidden' ) && jimenez_page_hidden( $post->ID ) );
}

/** Every URL that should be in search: home, pages, posts, projects. */
function jimenez_indexnow_all_urls() {
	$urls = array( home_url( '/' ) );
	$ids  = get_posts( array(
		'post_type'      => array_values( get_post_types( array( 'public' => true ) ) ),
		'post_status'    => 'publish',
		'posts_per_page' => 2000,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	foreach ( $ids as $id ) {
		if ( jimenez_is_public_url( get_post( $id ) ) ) {
			$urls[] = get_permalink( $id );
		}
	}
	return $urls;
}

/* Queue a URL when something is published or updated; send once at the end of the request. */
$GLOBALS['jimenez_indexnow_queue'] = array();

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) || 'publish' !== $new ) {
		return;
	}
	$type = get_post_type_object( $post->post_type );
	if ( ! $type || ! $type->public || 'attachment' === $post->post_type ) {
		return;
	}
	if ( ! jimenez_is_public_url( $post ) ) {
		return;
	}
	$GLOBALS['jimenez_indexnow_queue'][] = get_permalink( $post );
	if ( 'publish' === $new && 'publish' !== $old ) {
		$GLOBALS['jimenez_indexnow_queue'][] = home_url( '/' ); // New page or project: the home page lists it too.
	}
}, 20, 3 );

add_action( 'shutdown', function () {
	if ( ! empty( $GLOBALS['jimenez_indexnow_queue'] ) ) {
		jimenez_indexnow_submit( $GLOBALS['jimenez_indexnow_queue'] );
		$GLOBALS['jimenez_indexnow_queue'] = array();
	}
} );
