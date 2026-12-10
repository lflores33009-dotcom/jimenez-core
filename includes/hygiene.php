<?php
/**
 * Site hygiene fixes found by an Ahrefs Site Audit (Dec 2026):
 * - Jetpack share buttons are removed (their ?share= links returned 403 to crawlers and were nofollow);
 * - sitemaps list only pages that can be indexed, once, from one source (Yoast, when it is active);
 * - every page has a social image, so Open Graph and X cards are complete;
 * - robots.txt stops advertising a second sitemap and the share links.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- 1. Jetpack share buttons ---------- */

add_filter( 'sharing_show', '__return_false', 99 );               // Classic Jetpack sharing, added after post content.
add_filter( 'jetpack_sharing_counts', '__return_false' );
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_style( 'sharedaddy' );
	wp_dequeue_style( 'social-logos' );
	wp_dequeue_script( 'sharing-js' );
}, 100 );

add_filter( 'render_block', function ( $html, $block ) {         // The Sharing Buttons block, if it was ever added to a template.
	if ( ! empty( $block['blockName'] ) && 'jetpack/sharing-buttons' === $block['blockName'] ) {
		return '';
	}
	return $html;
}, 10, 2 );

add_filter( 'the_content', function ( $content ) {               // Safety net: drop any leftover ?share= links.
	if ( false === strpos( $content, '?share=' ) && false === strpos( $content, '&share=' ) ) {
		return $content;
	}
	return preg_replace( '#<div class="sharedaddy[^>]*>.*?</div>\s*</div>#s', '', $content );
}, 99 );

/* ---------- 2. Sitemaps: indexable pages only, one sitemap ---------- */

/** IDs of pages marked _jimenez_noindex. */
function jimenez_noindex_page_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array_map( 'intval', get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => '_jimenez_noindex', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => '1',                // phpcs:ignore WordPress.DB.SlowDBQuery
		) ) );
	}
	return $ids;
}

add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', function ( $ids ) {
	return array_values( array_unique( array_merge( (array) $ids, jimenez_noindex_page_ids() ) ) );
} );

add_filter( 'wpseo_sitemaps_providers', function ( $providers ) {   // Yoast: no author sitemap (author URLs redirect home).
	return array_values( array_filter( (array) $providers, function ( $p ) {
		return ! ( $p instanceof WPSEO_Author_Sitemap_Provider );
	} ) );
} );

if ( defined( 'WPSEO_VERSION' ) ) {                              // Yoast is the one sitemap, so Jetpack's copies go.
	add_filter( 'jetpack_active_modules', function ( $modules ) {
		return is_array( $modules ) ? array_values( array_diff( $modules, array( 'sitemaps' ) ) ) : $modules;
	}, 20 );
}

/**
 * Where a Jetpack sitemap address should go, or null if the address is not one of Jetpack's.
 * Only used when Yoast is active, because Yoast's /sitemap_index.xml is the one real sitemap.
 *
 * @param string $path Request path, for example "/sitemap.xml".
 * @return string|null
 */
function jimenez_jetpack_sitemap_target( $path ) {
	$path = '/' . trim( (string) $path, '/' );
	if ( preg_match( '#^/(sitemap\.xml|news-sitemap\.xml|sitemap-index-\d+\.xml|sitemap-\d+\.xml|image-sitemap-\d+\.xml|video-sitemap-\d+\.xml)$#', $path ) ) {
		return '/sitemap_index.xml';
	}
	return null;
}

add_action( 'plugins_loaded', function () {               // Runs before Jetpack answers the request.
	if ( ! defined( 'WPSEO_VERSION' ) || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$path   = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$target = jimenez_jetpack_sitemap_target( $path );
	if ( $target ) {
		header( 'Location: ' . home_url( $target ), true, 301 );
		exit;
	}
}, 1 );

add_action( 'do_robotstxt', function () {                  // Jetpack prints its own Sitemap lines here, so drop its callback.
	global $wp_filter;
	if ( ! defined( 'WPSEO_VERSION' ) || empty( $wp_filter['do_robotstxt'] ) ) {
		return;
	}
	foreach ( $wp_filter['do_robotstxt']->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $cb ) {
			$fn = $cb['function'];
			if ( is_array( $fn ) && is_object( $fn[0] ) && false !== strpos( get_class( $fn[0] ), 'Jetpack_Sitemap' ) ) {
				remove_action( 'do_robotstxt', $fn, $priority );
			}
		}
	}
}, 0 );

add_filter( 'robots_txt', function ( $output ) {
	if ( defined( 'WPSEO_VERSION' ) ) {
		$output = preg_replace( '#^Sitemap:\s*\S*/(sitemap\.xml|news-sitemap\.xml)\s*$#mi', '', $output );
	}
	$output = rtrim( preg_replace( "#\n{3,}#", "\n\n", $output ) );
	return $output . "\n\nUser-agent: *\nDisallow: /*?share=\n";
}, 99 );

/* ---------- 3. Social image on every page ---------- */

/** URL of the default 1200x630 social image. */
function jimenez_default_share_image() {
	return plugins_url( 'assets/share-default.jpg', JIMENEZ_CORE_DIR . '/jimenez-core.php' );
}

$jimenez_fill_image = function ( $image ) {
	return $image ? $image : jimenez_default_share_image();
};
add_filter( 'wpseo_opengraph_image', $jimenez_fill_image, 20 );
add_filter( 'wpseo_twitter_image', $jimenez_fill_image, 20 );

add_action( 'wpseo_add_opengraph_images', function ( $images ) {   // Yoast builds og:image from this list; add the default when it is empty.
	if ( is_object( $images ) && method_exists( $images, 'has_images' ) && method_exists( $images, 'add_image_by_url' ) && ! $images->has_images() ) {
		$images->add_image_by_url( jimenez_default_share_image() );
	}
}, 20 );

add_action( 'wp_head', function () {                              // No SEO plugin: seo.php prints the tags, this swaps in the default image.
	if ( jimenez_seo_plugin_active() ) {
		return;
	}
	$has_logo = (bool) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
	if ( ! $has_logo ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( jimenez_default_share_image() ) );
	}
}, 3 );

/* ---------- 4. Old date-style post addresses ---------- */

add_action( 'template_redirect', function () {                    // /2026/12/09/post-name/ -> the post's current address.
	if ( ! is_404() || empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! preg_match( '#^/\d{4}/\d{2}/\d{2}/([^/]+)/?$#', $path, $m ) ) {
		return;
	}
	$posts = get_posts( array(
		'name'           => sanitize_title( $m[1] ),
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'no_found_rows'  => true,
	) );
	if ( $posts ) {
		wp_safe_redirect( get_permalink( $posts[0] ), 301 );
		exit;
	}
}, 1 );
