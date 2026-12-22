<?php
/**
 * 1.3.1 wording and link changes on pages that already exist.
 *
 * Every change is an exact old => new pair and is applied only when the old text is on the page once,
 * so a page that was edited by hand keeps its own words. WordPress keeps the old version under Revisions.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @return array Page path ("" is the home page) => [ old text => new text ].
 */
function jimenez_page_wording() {
	$ap_h3 = function ( $title, $text ) {
		return jimenez_ap_h( $title, 3 ) . jimenez_ap_p( $text );
	};
	$faq = function ( $q, $a ) {
		return "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$q}</summary><!-- wp:paragraph -->\n<p>{$a}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n";
	};
	$area = jimenez_area_pages();
	$swed = $area['service-areas/swedesboro'];
	$pool = jimenez_ap_h( 'Pool decks in Swedesboro and Woolwich', 3 );
	$hoa  = "<!-- wp:list-item -->\n<li>If your neighborhood has a homeowners association";
	$perm = "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>What do I need for a patio permit in Woolwich?";

	return array(
		''                                  => array(
			'<p class="js-lede">Most of our work is patios, planting and outdoor living. In winter' => '<p class="js-lede">Most of our work is patios, planting and outdoor living. We also build <a href="/services/retaining-walls/">retaining walls</a> and <a href="/services/paver-driveways/">paver driveways</a>. In winter',
			'<h3>Hardscaping</h3><p>Paver and natural stone patios, walkways, walls, steps and driveways.</p>' => '<h3>Hardscaping</h3><p>Paver and natural stone patios, walkways, retaining walls, steps and driveways.</p>',
			'We also take projects in Salem, Gloucester and Burlington counties.' => 'We also take projects in Salem, <a href="/service-areas/gloucester-county/">Gloucester</a> and Burlington counties.',
		),
		'services/hardscaping'              => array(
			'<span>To hold back a slope or level out part of the yard.</span>' => '<span>To hold back a slope or level out part of the yard. <a href="/services/retaining-walls/">See retaining walls</a></span>',
			'<span>Paver and stone driveways.</span>' => '<span>Paver and stone driveways. <a href="/services/paver-driveways/">See paver driveways</a></span>',
			'">Woodstown and Pilesgrove</a>. See <a href="/service-areas/">all the towns we serve</a>.' => '">Woodstown and Pilesgrove</a>. We also work across <a href="/service-areas/gloucester-county/">Gloucester County</a>. See <a href="/service-areas/">all the towns we serve</a>.',
		),
		'services/water-and-fire-features'  => array(
			'and across Cumberland, Salem and Gloucester counties.' => 'and across Cumberland, Salem and <a href="/service-areas/gloucester-county/">Gloucester</a> counties, including <a href="/service-areas/swedesboro/">Swedesboro and Woolwich</a>.',
		),
		'cost-guide'                        => array(
			'<a href="/services/hardscaping/">Paver patios and hardscaping</a> · <a href="/services/pool-decking/">Pool deck pavers</a>' => '<a href="/services/hardscaping/">Paver patios and hardscaping</a> · <a href="/services/retaining-walls/">Retaining walls</a> · <a href="/services/paver-driveways/">Paver driveways</a> · <a href="/services/pool-decking/">Pool deck pavers</a>',
		),
		'service-areas/gloucester-county'   => array(
			'<h1 class="wp-block-heading">Landscaping and hardscaping in <mark' => '<h1 class="wp-block-heading">Patio and landscaping contractor in <mark',
			'Jimenez Scapez designs and builds paver patios, outdoor living spaces, pool decks and planting across Gloucester County, New Jersey.' => 'Jimenez Scapez is a patio contractor based in Bridgeton. We design and build paver patios, outdoor living spaces, pool decks and planting across Gloucester County, New Jersey.',
			'pergolas, seating walls and fire pits planned as one space,' => 'pergolas, seating walls and <a href="/services/water-and-fire-features/">fire pits</a> planned as one space,',
		),
		'service-areas/swedesboro'          => array(
			'builds paver patios, outdoor living spaces and pool decks in Swedesboro and Woolwich Township, Gloucester County.' => 'builds paver patios, fire pits, outdoor living spaces and pool decks in Swedesboro and Woolwich Township, Gloucester County.',
			$pool => $ap_h3( $swed['work'][2][0], $swed['work'][2][1] ) . $pool,
			$hoa  => "<!-- wp:list-item -->\n<li>{$swed['before'][2]}</li>\n<!-- /wp:list-item -->" . $hoa,
			$perm => $faq( $swed['faq'][1][0], $swed['faq'][1][1] ) . $perm,
		),
	);
}

/** Search descriptions: page path => [ old, new ]. */
function jimenez_page_descriptions() {
	$area = jimenez_area_pages();
	return array(
		'service-areas/gloucester-county' => array( 'Paver patios, outdoor living, pool decks and landscape design across Gloucester County, NJ, from Mullica Hill to Washington Township. Free estimate.', $area['service-areas/gloucester-county']['desc'] ),
		'service-areas/swedesboro'        => array( 'Paver patios, outdoor living and pool decks in Swedesboro and Woolwich Township, Gloucester County. Owner on every job. Free site visit and quote.', $area['service-areas/swedesboro']['desc'] ),
	);
}

/**
 * @return string[] What changed, and any text that was not found, for the tests.
 */
function jimenez_apply_page_wording() {
	$changed = array();
	// Saving a page again would strip its SVG icons, so filters stay off until every save is done.
	kses_remove_filters();
	foreach ( jimenez_page_wording() as $path => $pairs ) {
		$page = '' === $path ? get_post( (int) get_option( 'page_on_front' ) ) : get_page_by_path( $path );
		if ( ! $page || 'page' !== $page->post_type ) {
			continue;
		}
		$content = $page->post_content;
		$done    = 0;
		foreach ( $pairs as $old => $new ) {
			// Skip text that is gone, repeated, or already changed.
			if ( 1 === substr_count( $content, $old ) && false === strpos( $content, $new ) ) {
				$content = str_replace( $old, $new, $content );
				$done++;
			}
		}
		if ( $done ) {
			wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ) );
			$changed[] = ( '' === $path ? 'home' : $path ) . ": {$done} of " . count( $pairs ) . ' wording changes';
		}
	}

	foreach ( jimenez_page_descriptions() as $path => $desc ) {
		$page = get_page_by_path( $path );
		if ( $page && $desc[0] === (string) get_post_meta( $page->ID, '_yoast_wpseo_metadesc', true ) ) {
			update_post_meta( $page->ID, '_yoast_wpseo_metadesc', $desc[1] );
			if ( $desc[0] === $page->post_excerpt ) {
				wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_excerpt' => $desc[1] ) ) );
			}
			$changed[] = $path . ': search description';
		}
	}
	kses_init(); // Back to what this user normally has.
	return $changed;
}
