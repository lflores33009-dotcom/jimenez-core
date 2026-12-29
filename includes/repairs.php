<?php
/**
 * One-time data repairs. Each one runs once, the first time an admin screen loads after an update,
 * and only touches a page that still holds the known wrong value, so later hand edits are never overwritten.
 *
 * 1.0.9
 * - Pennsville landscape design had Pittsgrove's search title and description; Pittsgrove's read "We walks".
 * - Sprinkler installation has real content but was still marked "do not index".
 *
 * 1.1.0
 * - The Spanish page is created at /es/ as a draft, if there is no page there yet.
 *
 * 1.2.0
 * - Publishes the Gloucester County, Retaining walls and Paver driveways pages, and rewrites the
 *   Mullica Hill, Washington Township, Swedesboro, Vineland and Bridgeton pages (area-pages.php).
 *   A page is only rewritten while it still holds the "[Vicente to confirm]" note.
 * - Service areas links to the Gloucester County page; the sprinkler page also says "irrigation".
 *
 * 1.3.0
 * - The WordPress site title and Yoast's site and organization names become "Jimenez Scapez"
 *   (they read "jimenezscapez", which Google can show as the site name). Only if they still say that.
 * - Six search titles that were too long get shorter versions, only where the old title is still there.
 * - Every public page is sent to IndexNow once, so Bing picks up the whole site.
 *
 * 1.3.1 (page-wording.php)
 * - Gloucester County says "patio contractor"; Swedesboro and Woolwich gets a fire pit section.
 * - Home, Hardscaping, Fire features and the Cost guide link to Retaining walls, Paver driveways,
 *   Gloucester County and Swedesboro. Each change only runs where the old text is still there.
 *
 * 1.3.12 (page-wording.php)
 * - Paver patios, Swedesboro and Woolwich, and Decks open with the words people search for. Paver patios
 *   gets a section on comparing contractors, Decks one on repair or replacement.
 * - Woodstown and Pilesgrove gets a finished page (area-pages.php) and opens to search.
 * - Other pages link to Paver patios, and Hardscaping no longer has the same headline.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JIMENEZ_REPAIRS_LEVEL', '1.3.12' );

/**
 * Search title and description each page should have, and the text that marks the old wrong value.
 *
 * @return array Page path => [ title, description, bad text ].
 */
function jimenez_repair_meta() {
	return array(
		'service-areas/pennsville/landscape-design' => array(
			'Landscape Design in Pennsville, NJ | Jimenez Scapez',
			'Landscape design in Pennsville, NJ. We walk the property with you and draw the plan, then our crew builds it. You get a written price first.',
			'Pittsgrove',
		),
		'service-areas/pittsgrove/landscape-design' => array(
			'Landscape Design in Pittsgrove & Elmer, NJ | Jimenez Scapez',
			'We walk your yard in Pittsgrove and Elmer, NJ, draw a plan for the patio, planting and lighting, and our crew builds it. Written price, no obligation.',
			'We walks',
		),
	);
}

/**
 * Run the repairs once per level. Returns what it changed, for the tests.
 *
 * @param bool $force Run even if this level already ran.
 * @return string[]
 */
function jimenez_run_repairs( $force = false ) {
	if ( ! $force && version_compare( (string) get_option( 'jimenez_repairs_level', '0' ), JIMENEZ_REPAIRS_LEVEL, '>=' ) ) {
		return array();
	}
	$changed = array();

	foreach ( jimenez_repair_meta() as $path => $fix ) {
		$page = get_page_by_path( $path );
		if ( ! $page || 'publish' !== $page->post_status ) {
			continue;
		}
		list( $title, $desc, $bad ) = $fix;
		$old_title = (string) get_post_meta( $page->ID, '_yoast_wpseo_title', true );
		$old_desc  = (string) get_post_meta( $page->ID, '_yoast_wpseo_metadesc', true );

		if ( false !== strpos( $old_title . $old_desc, $bad ) ) {
			update_post_meta( $page->ID, '_yoast_wpseo_title', $title );
			update_post_meta( $page->ID, '_yoast_wpseo_metadesc', $desc );
			$changed[] = $path . ': search title and description';
		}
		if ( false !== strpos( $page->post_excerpt, $bad ) ) {
			wp_update_post( array( 'ID' => $page->ID, 'post_excerpt' => $desc ) );
			$changed[] = $path . ': excerpt';
		}
	}

	$sprinkler = get_page_by_path( 'services/sprinkler-installation' );
	if ( $sprinkler && 'publish' === $sprinkler->post_status
		&& str_word_count( wp_strip_all_tags( $sprinkler->post_content ) ) >= 300 ) {
		if ( get_post_meta( $sprinkler->ID, '_jimenez_noindex', true ) ) {
			delete_post_meta( $sprinkler->ID, '_jimenez_noindex' );
			$changed[] = 'services/sprinkler-installation: page switch';
		}
		if ( '1' === (string) get_post_meta( $sprinkler->ID, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			delete_post_meta( $sprinkler->ID, '_yoast_wpseo_meta-robots-noindex' );
			$changed[] = 'services/sprinkler-installation: Yoast setting';
		}
	}

	if ( jimenez_create_spanish_draft() ) {
		$changed[] = 'es: Spanish page created as a draft';
	}

	// "We" goes first: the steps after it look for, and write, the "we" text.
	$changed = array_merge( $changed, jimenez_apply_we_voice(), jimenez_apply_area_pages(), jimenez_apply_link_fixes(), jimenez_fix_site_name(), jimenez_shorten_titles(), jimenez_apply_page_wording(), jimenez_apply_closings() );

	if ( $changed && class_exists( 'WPSEO_Sitemaps_Cache' ) && method_exists( 'WPSEO_Sitemaps_Cache', 'clear' ) ) {
		WPSEO_Sitemaps_Cache::clear();
	}
	if ( version_compare( (string) get_option( 'jimenez_repairs_level', '0' ), '1.3.0', '<' ) && function_exists( 'jimenez_indexnow_submit' )
		&& jimenez_indexnow_submit( jimenez_indexnow_all_urls() ) ) {
		$changed[] = 'IndexNow: all public pages sent';
	}
	update_option( 'jimenez_repairs_level', JIMENEZ_REPAIRS_LEVEL, false );
	return $changed;
}

/**
 * "jimenezscapez" (any case, no space) becomes "Jimenez Scapez" in the WordPress title and Yoast's names.
 *
 * @return string[]
 */
function jimenez_fix_site_name() {
	$changed = array();
	$name    = jimenez_business()['name'];
	$is_old  = function ( $value ) use ( $name ) {
		$value = trim( (string) $value );
		return $value !== $name && ( '' === $value || 'jimenezscapez' === strtolower( str_replace( array( ' ', '-', '_' ), '', $value ) ) );
	};
	if ( $is_old( get_option( 'blogname' ) ) ) {
		update_option( 'blogname', $name );
		$changed[] = 'Site title: ' . $name;
	}
	if ( class_exists( 'WPSEO_Options' ) && method_exists( 'WPSEO_Options', 'get' ) && method_exists( 'WPSEO_Options', 'set' ) ) {
		foreach ( array( 'website_name', 'company_name' ) as $key ) {
			if ( $is_old( WPSEO_Options::get( $key, '' ) ) ) {
				WPSEO_Options::set( $key, $name );
				$changed[] = 'Yoast ' . $key . ': ' . $name;
			}
		}
	}
	return $changed;
}

/**
 * Shorter search titles (under 60 characters, so Google does not cut them). Path => [ old (one or a list), new ].
 *
 * @return array
 */
function jimenez_short_titles() {
	return array(
		'services/hardscaping'              => array( 'Paver Patios & Hardscaping in South Jersey | Jimenez Scapez', 'Hardscaping Contractor in South Jersey | Jimenez Scapez' ),
		'blog'                              => array( 'Blog: Landscaping, Hardscaping and Snow Removal in South Jersey | Jimenez Scapez', 'Landscaping & Hardscaping Answers | Jimenez Scapez' ),
		'service-areas/swedesboro'          => array( array( 'Paver Patios & Landscaping in Swedesboro & Woolwich, NJ | Jimenez Scapez', 'Paver Patios in Swedesboro & Woolwich, NJ | Jimenez Scapez' ), 'Outdoor Living & Patios in Woolwich & Swedesboro, NJ' ),
		'service-areas/washington-township' => array( 'Paver Patios & Landscaping in Washington Township, NJ | Jimenez Scapez', 'Paver Patios, Washington Township NJ | Jimenez Scapez' ),
		'service-areas/gloucester-county'   => array( array( 'Landscaping & Paver Patios in Gloucester County, NJ | Jimenez Scapez', 'Paver Patios in Gloucester County, NJ | Jimenez Scapez', 'Patio Contractor in Gloucester County, NJ | Jimenez Scapez' ), 'Patio Contractor & Installer in Gloucester County, NJ' ),
		'services/paver-patios'             => array( 'Paver Patio Installers in South Jersey | Jimenez Scapez', 'Patio Contractor & Paver Patio Installers, South Jersey' ),
		'services/decks'                    => array( 'Composite Deck Builder in South Jersey | Jimenez Scapez', 'Deck Repair & Composite Deck Builder in South Jersey' ),
		'services/sprinkler-installation'   => array( 'Sprinkler & Irrigation Installation, South Jersey | Jimenez Scapez', 'Sprinkler Installation, South Jersey | Jimenez Scapez' ),
	);
}

/** @return string[] */
function jimenez_shorten_titles() {
	$changed = array();
	foreach ( jimenez_short_titles() as $path => $titles ) {
		$page = get_page_by_path( $path );
		if ( ! $page ) {
			continue;
		}
		foreach ( array( '_yoast_wpseo_title', '_jimenez_seo_title' ) as $key ) {
			if ( in_array( (string) get_post_meta( $page->ID, $key, true ), (array) $titles[0], true ) ) {
				update_post_meta( $page->ID, $key, $titles[1] );
				$changed[] = $path . ': shorter title (' . $key . ')';
			}
		}
	}
	return $changed;
}

add_action( 'admin_init', function () {
	jimenez_run_repairs();
} );
