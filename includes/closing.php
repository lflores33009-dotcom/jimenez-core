<?php
/**
 * 1.3.2: how each page closes. The last section names the result the visitor wants, in the words they search,
 * then what happens next, then one gold button. Also a button after each cost section and working county cards.
 *
 * Text is changed only where the old wording is still there, so a page edited by hand keeps its own words.
 * WordPress keeps the old version under Revisions.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Closing words for one page. Buttons stay at 28 characters or fewer so they fit one line on a small phone.
 *
 * @param string $path  Page path ("" is the home page).
 * @param string $title Page title, used for town names.
 * @return array|null [ heading or null to keep it, text or null to keep it, button ]
 */
function jimenez_closing_words( $path, $title ) {
	$free = 'The visit is free, with no obligation.';
	$walk = "Vicente walks the yard with you, hears how you want to use it, and gives you the price in writing. {$free}";
	$snow = "Tell Vicente if it's a home or a business and what needs clearing. He'll call you back, and the quote is free.";
	$plan = "Vicente walks the yard with you, then we draw up the plan: layout, materials and plants. You get the price in writing before any work starts. {$free}";

	$pages = array(
		''                                  => array( 'Transform your South Jersey backyard', $walk, 'Transform my backyard' ),
		'services/hardscaping'              => array( 'Transform your backyard with a new paver patio', $walk, 'Transform my backyard' ),
		'services/retaining-walls'          => array( 'Turn a sloped yard into usable space with a retaining wall', "Vicente comes to see the slope and gives you the price in writing. {$free}", 'Plan my retaining wall' ),
		'services/paver-driveways'          => array( 'Come home to a new paver driveway', "Vicente comes to see the driveway and gives you the price in writing. {$free}", 'Upgrade my driveway' ),
		'services/outdoor-living'           => array( 'See what your backyard could look like with an outdoor kitchen', "Vicente walks the yard with you and plans the kitchen, seating and lighting as one space. You get the price in writing. {$free}", 'Transform my backyard' ),
		'services/pool-decking'             => array( 'Transform your backyard with a new pool deck', "Vicente comes to see the pool and gives you the price in writing. {$free}", 'Transform my pool area' ),
		'services/decks'                    => array( 'Transform your backyard with a composite deck', $walk, 'Start my new deck' ),
		'services/landscape-design'         => array( 'See what your yard could look like with a landscape design', $plan, 'See what my yard could be' ),
		'services/landscaping'              => array( 'Transform your yard with new landscaping', $walk, 'Transform my yard' ),
		'services/landscape-lighting'       => array( 'See your home after dark with landscape lighting', "Vicente walks the yard with you, talks through where the lights go, and gives you the price in writing. {$free}", 'Light up my yard' ),
		'services/water-and-fire-features'  => array( 'Picture your backyard with a fire pit or water feature', $walk, 'Transform my backyard' ),
		'services/sod-aeration-overseeding' => array( 'Bring your lawn back with sod, aeration or overseeding', "Vicente comes to see the lawn and gives you the price in writing. {$free}", 'Bring back my lawn' ),
		'services/sprinkler-installation'   => array( 'Put the hose away with a new sprinkler system', "Vicente walks the yard with you and gives you the price in writing. {$free}", 'Plan my sprinkler system' ),
		'services/snow-removal'             => array( 'Get your snow removal lined up before the next storm', $snow, 'Get my snow removal quote' ),
		'services/tree-removal'             => array( 'Have that tree looked at before it becomes a problem', "Vicente comes to see the tree and gives you the price in writing. {$free}", 'Get my tree removal quote' ),
		'services/christmas-lights'         => array( 'Picture your home in Christmas lights', "Tell Vicente about the house. He'll call you back, set up a free visit and give you the price in writing.", 'Light up my home' ),
		'service-areas'                     => array( 'Transform your yard anywhere in our four counties', $walk, 'Transform my yard' ),
		'cost-guide'                        => array( 'Know the price before you transform your yard', "Vicente comes to see the job and gives you the price in writing before any work starts. {$free}", 'Get my price in writing' ),
		'faq'                               => array( 'Ready to transform your backyard?', $walk, 'Transform my backyard' ),
		'projects'                          => array( null, null, 'Transform my backyard' ),
	);
	if ( isset( $pages[ $path ] ) ) {
		return $pages[ $path ];
	}

	$parts = explode( '/', $path );
	if ( 'service-areas' !== $parts[0] ) {
		return null;
	}
	if ( 2 === count( $parts ) ) {
		$town = str_replace( ' and ', ' or ', $title );
		return array( "Transform your {$town} backyard", $walk, 'Transform my backyard' );
	}
	if ( 3 === count( $parts ) ) {
		$parent = get_page_by_path( $parts[0] . '/' . $parts[1] );
		$town   = $parent ? preg_replace( '/ and .*/', '', $parent->post_title ) : '';
		$jobs   = array(
			'paver-patios'     => array( "Transform your {$town} backyard with a paver patio", $walk, 'Transform my backyard' ),
			'outdoor-living'   => array( "See what your {$town} backyard could look like with an outdoor kitchen", $walk, 'Transform my backyard' ),
			'pool-decks'       => array( "Transform your {$town} backyard with a new pool deck", $walk, 'Transform my pool area' ),
			'landscape-design' => array( "See what your {$town} yard could look like", $plan, 'See what my yard could be' ),
			'snow-removal'     => array( "Get your {$town} snow removal lined up before the next storm", $snow, 'Get my snow removal quote' ),
		);
		return $town && isset( $jobs[ $parts[2] ] ) ? $jobs[ $parts[2] ] : null;
	}
	return null;
}

/**
 * New closing words in a page's stored text.
 *
 * @return string The same text when the old closing is not there word for word.
 */
function jimenez_new_closing( $content, $words ) {
	list( $heading, $text, $button ) = $words;
	$at = strrpos( $content, '<h2 class="wp-block-heading">' );
	if ( false === $at ) {
		return $content;
	}
	$start = substr( $content, 0, $at );
	$end   = substr( $content, $at );
	$swap  = array( '#(estimate">)Get my free estimate(</a>)#' => $button );
	if ( null !== $heading ) {
		$swap['#(^<h2 class="wp-block-heading">)(?:Ready to plan your yard\?|Ready to get started\?|Request your free [^<]+ estimate)(</h2>)#'] = $heading;
		$swap['#(<p class="js-lede">)(?:Call Vicente, or send the form and he(?:\'|’)ll call you back\.|Send the short form or call Vicente\. He(?:\'|’)ll come out to see the job in [^<.]+\.)(</p>)#u'] = $text;
	}
	foreach ( $swap as $find => $new ) {
		$end = preg_replace_callback( $find, function ( $m ) use ( $new ) {
			return $m[1] . $new . $m[2];
		}, (string) $end, -1, $count );
		if ( 1 !== $count ) {
			return $content; // Edited by hand: leave the whole section alone.
		}
	}
	return $start . $end;
}

/** A gold button right after the section that explains the price. */
function jimenez_add_price_button( $content ) {
	if ( false !== strpos( $content, 'Get my price in writing' ) ) {
		return $content;
	}
	$button = "\n\n<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"#estimate\">Get my price in writing</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";
	$new    = preg_replace( '#<p class="js-muted">More detail in our <a href="/cost-guide/">[^<]+</a>\.</p>\n<!-- /wp:paragraph -->#', '$0' . $button, $content, -1, $count );
	return 1 === $count ? $new : $content;
}

/** County cards: every one is a link. Salem and Burlington have no page yet, so they lead to their own card, then the form. */
function jimenez_link_county_cards( $content, $path ) {
	$links = '' === $path
		? array( 'Salem' => '/service-areas/#salem-county', 'Gloucester' => '/service-areas/gloucester-county/', 'Burlington' => '/service-areas/#burlington-county' )
		: array( 'Salem' => '/contact/#estimate', 'Burlington' => '/contact/#estimate' );
	foreach ( $links as $county => $url ) {
		$id    = '' === $path ? '' : ' id="' . strtolower( $county ) . '-county"';
		$label = '' === $path ? "{$county} County" : "Get a free estimate in {$county} County";
		$content = preg_replace(
			'#<div class="js-card js-glass">(<span class="js-card-icon"><svg(?:(?!</svg>).)*</svg></span><h3>' . $county . ' County</h3><p>[^<]*</p>)</div>#s',
			'<a class="js-card js-glass"' . $id . ' href="' . $url . '">$1<span class="js-card-more">' . $label . '</span></a>',
			$content
		);
	}
	if ( '' === $path ) { // Cumberland was already a link, without the arrow the others have.
		$content = preg_replace( '#(<h3>Cumberland County</h3><p>[^<]*</p>)</a>#', '$1<span class="js-card-more">Cumberland County</span></a>', $content );
	}
	return $content;
}

/**
 * @return string[] What changed, for the tests.
 */
function jimenez_apply_closings() {
	$changed = array();
	$front   = (int) get_option( 'page_on_front' );
	// Saving a page again would strip its SVG icons, so filters stay off until every save is done.
	kses_remove_filters();
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1 ) ) as $page ) {
		$path    = $page->ID === $front ? '' : get_page_uri( $page );
		$content = $page->post_content;
		$words   = jimenez_closing_words( $path, $page->post_title );
		if ( $words ) {
			$content = jimenez_new_closing( $content, $words );
		}
		if ( 0 === strpos( $path, 'services/' ) ) {
			$content = jimenez_add_price_button( $content );
		}
		if ( '' === $path || 'service-areas' === $path ) {
			$content = jimenez_link_county_cards( $content, $path );
		}
		if ( $content && $content !== $page->post_content ) {
			wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ) );
			$changed[] = ( '' === $path ? 'home' : $path ) . ': closing section';
		}
	}
	kses_init(); // Back to what this user normally has.
	return $changed;
}
