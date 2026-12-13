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
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JIMENEZ_REPAIRS_LEVEL', '1.2.0' );

/**
 * Search title and description each page should have, and the text that marks the old wrong value.
 *
 * @return array Page path => [ title, description, bad text ].
 */
function jimenez_repair_meta() {
	return array(
		'service-areas/pennsville/landscape-design' => array(
			'Landscape Design in Pennsville, NJ | Jimenez Scapez',
			'Landscape design in Pennsville, NJ. Vicente walks the property with you and draws the plan, then our crew builds it. You get a written price first.',
			'Pittsgrove',
		),
		'service-areas/pittsgrove/landscape-design' => array(
			'Landscape Design in Pittsgrove & Elmer, NJ | Jimenez Scapez',
			'Vicente walks your yard in Pittsgrove and Elmer, NJ, draws a plan for the patio, planting and lighting, and our crew builds it. Written price, no obligation.',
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

	$changed = array_merge( $changed, jimenez_apply_area_pages(), jimenez_apply_link_fixes() );

	if ( $changed && class_exists( 'WPSEO_Sitemaps_Cache' ) && method_exists( 'WPSEO_Sitemaps_Cache', 'clear' ) ) {
		WPSEO_Sitemaps_Cache::clear();
	}
	update_option( 'jimenez_repairs_level', JIMENEZ_REPAIRS_LEVEL, false );
	return $changed;
}

add_action( 'admin_init', function () {
	jimenez_run_repairs();
} );
