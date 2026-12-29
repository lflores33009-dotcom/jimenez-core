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
			$perm => $faq( $swed['faq'][2][0], $swed['faq'][2][1] ) . $perm,
		),
	);
}

/**
 * 1.3.3: words from Search Console (Nov 22 to Dec 20, 2026), on the pages Google already shows for them.
 * Runs after jimenez_page_wording(), so it works from either the 1.2.0 or the 1.3.1 text.
 *
 * @return array Same shape as jimenez_page_wording().
 */
function jimenez_search_wording() {
	$area = jimenez_area_pages();
	$glou = $area['service-areas/gloucester-county'];
	$swed = $area['service-areas/swedesboro'];
	$h3   = function ( $item ) {
		return jimenez_ap_h( $item[0], 3 ) . jimenez_ap_p( $item[1] );
	};
	$faq  = function ( $item ) {
		return "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$item[0]}</summary><!-- wp:paragraph -->\n<p>{$item[1]}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n";
	};
	$q    = "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>";
	$free = $q . 'Is the estimate free in Gloucester County too?';
	$pits = $q . 'Do you install fire pits in Swedesboro and Woolwich?';
	$bed  = jimenez_ap_h( 'Planting and lighting', 3 );

	return array(
		'service-areas/gloucester-county' => array(
			'is a patio contractor based in Bridgeton.' => 'is a patio contractor and installer based in Bridgeton.',
			'">Paver patios and walkways</h3>'          => '">' . $glou['work'][0][0] . '</h3>',
			$free                                       => $faq( $glou['faq'][1] ) . $free,
		),
		'service-areas/swedesboro'        => array(
			'<h1 class="wp-block-heading">Paver patios and landscaping in <mark' => '<h1 class="wp-block-heading">Outdoor living and paver patios in <mark',
			'Jimenez Scapez designs and builds paver patios, fire pits, outdoor living spaces and pool decks in Swedesboro and Woolwich Township, Gloucester County.' => $swed['lede'],
			'Outdoor kitchens, pergolas, seating walls and fire pits, planned together so the space works as one room.' => $swed['work'][1][1],
			$bed  => $h3( $swed['work'][4] ) . $bed,
			$pits => $faq( $swed['faq'][1] ) . $pits,
		),
		'service-areas/bridgeton'         => array(
			'">Paver patios in Bridgeton</h3>' => '">Paver installation and patios in Bridgeton</h3>',
		),
		'services/decks'                  => array(
			'New composite decks, deck repair and refinishing</h2>' => 'New composite decks, deck repair and deck restoration</h2>',
			'We do deck building in <a href="/service-areas/bridgeton/">Bridgeton</a> and across Cumberland, Salem and Gloucester counties.' => 'We build and repair decks in <a href="/service-areas/bridgeton/">Bridgeton</a> and across Cumberland, Salem and Gloucester counties, including <a href="/service-areas/swedesboro/">Swedesboro and Woolwich</a>, <a href="/service-areas/mullica-hill/">Mullica Hill</a> and Woodstown.',
		),
		'services/hardscaping'            => array(
			'We also work across <a href="/service-areas/gloucester-county/">Gloucester County</a>.' => 'We are also a <a href="/service-areas/gloucester-county/">patio contractor in Gloucester County</a>.',
		),
	);
}

/**
 * 1.3.6: the home page names what people search for (Search Console, Nov 22 to Dec 20, 2026)
 * and links to the pages Google already shows for those searches.
 *
 * @return array Same shape as jimenez_page_wording().
 */
function jimenez_home_wording() {
	$q   = "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>";
	$faq = function ( $question, $answer ) use ( $q ) {
		return $q . "{$question}</summary><!-- wp:paragraph -->\n<p>{$answer}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n";
	};
	$how   = "<!-- wp:group {\"align\":\"full\",\"className\":\"js-section is-dark\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull js-section is-dark\"><!-- wp:paragraph {\"className\":\"js-eyebrow\"} -->\n<p class=\"js-eyebrow\">How it works</p>";
	$patio = "<!-- wp:group {\"align\":\"full\",\"className\":\"js-section is-stone\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull js-section is-stone\">"
		. "<!-- wp:paragraph {\"className\":\"js-eyebrow\"} -->\n<p class=\"js-eyebrow\">Paver patios</p>\n<!-- /wp:paragraph -->\n\n"
		. "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Patio contractor in South Jersey</h2>\n<!-- /wp:heading -->\n\n"
		. "<!-- wp:paragraph {\"className\":\"js-lede\"} -->\n<p class=\"js-lede\">We install paver and natural stone patios, walkways, steps and retaining walls. We visit the yard, draw the layout and give you the price in writing before work starts.</p>\n<!-- /wp:paragraph -->\n\n"
		. "<!-- wp:paragraph -->\n<p>Read about our <a href=\"/services/hardscaping/\">paver patios and hardscaping</a>, or see our work as a <a href=\"/service-areas/gloucester-county/\">patio contractor in Gloucester County</a>.</p>\n<!-- /wp:paragraph -->\n\n"
		. "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"#estimate\">Transform my backyard</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons --></div>\n<!-- /wp:group -->\n\n";
	$areas = $q . 'What areas do you serve?';

	return array(
		'' => array(
			'>Landscape design</mark> and hardscaping in Bridgeton and South Jersey</h1>' => '>Landscaping,</mark> patios and hardscaping in South Jersey</h1>',
			'Patios, decks, planting, lighting and outdoor living for homes across Cumberland, Salem, Gloucester and Burlington counties. We design your yard, and the owner is on site while we build it.' => "We're a landscaping and hardscaping contractor serving South Jersey. We design and build patios, decks, planting and outdoor living across Cumberland, Salem, Gloucester and Burlington counties. The owner is on site while we build.",
			'<h3>Decks</h3><p>New composite decks, plus repairs, refinishing, railings and stairs.</p>' => "<h3>Decks and deck repair</h3><p>We repair boards, railings and stairs, and build new composite decks. Tell us what's loose or worn and we'll come look at it.</p>",
			$how   => $patio . $how,
			$areas => $faq( 'Do you install pavers across South Jersey?', 'Yes. We install paver patios, walkways and driveways across Cumberland, Salem, Gloucester and Burlington counties. See <a href="/service-areas/">the towns we serve</a>.' )
				. $faq( 'How much does a paver patio cost?', 'It depends on the size, the ground, access and materials, so we price it in writing after a free visit. Our <a href="/cost-guide/">cost guide</a> explains what moves the price.' )
				. $areas,
		),
	);
}

/**
 * 1.3.8: the home page speaks to all of South Jersey, not one town. The Bridgeton page covers Bridgeton.
 * Runs first: jimenez_home_wording() writes the new text, so the old text has to be gone before it looks.
 *
 * @return array Same shape as jimenez_page_wording().
 */
function jimenez_home_region_wording() {
	return array(
		'' => array(
			'">Landscape design and build · Bridgeton, NJ</p>' => '">Landscape design and build · South Jersey</p>',
			' patios and hardscaping in Bridgeton and South Jersey</h1>' => ' patios and hardscaping in South Jersey</h1>',
			'and hardscaping contractor based in Bridgeton, NJ. We design' => 'and hardscaping contractor serving South Jersey. We design',
			'>Twelve services, one team from Bridgeton</h2>' => '>Twelve services, one South Jersey team</h2>',
			'>Patio contractor for Bridgeton and Gloucester County</h2>' => '>Patio contractor in South Jersey</h2>',
			'>Based in Bridgeton, working across four counties</h2>' => '>Working across four South Jersey counties</h2>',
			'<summary>Do you install pavers in Bridgeton?</summary>' => '<summary>Do you install pavers across South Jersey?</summary>',
			'<p>Yes. <a href="/service-areas/bridgeton/">Bridgeton</a> is our home base. We install paver patios, walkways and driveways here and across Cumberland County.</p>' => '<p>Yes. We install paver patios, walkways and driveways across Cumberland, Salem, Gloucester and Burlington counties. See <a href="/service-areas/">the towns we serve</a>.</p>',
			"<p>We're based in Bridgeton and work across Cumberland, Salem, Gloucester and Burlington counties in New Jersey.</p>" => '<p>We work across Cumberland, Salem, Gloucester and Burlington counties in South Jersey.</p>',
		),
	);
}

/** Links into pages that had few or none from inside other pages (page path => old => new). */
function jimenez_link_wording() {
	return array(
		''                                => array(
			'the person who designed it makes the call.</p>' => 'the person who designed it makes the call. <a href="/about/">About Jimenez Scapez</a>.</p>',
			"<h2 class=\"wp-block-heading\">Common questions</h2>\n<!-- /wp:heading -->" => "<h2 class=\"wp-block-heading\">Common questions</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>More answers are on our <a href=\"/faq/\">questions page</a>.</p>\n<!-- /wp:paragraph -->",
			'Read about our <a href="/services/hardscaping/">paver patios and hardscaping</a>' => 'Read about <a href="/services/paver-patios/">paver patio installation</a> and <a href="/services/hardscaping/">hardscaping</a>',
		),
		'services/hardscaping'            => array(
			'in the shape, color and pattern you pick.</span></li>' => 'in the shape, color and pattern you pick. <a href="/services/paver-patios/">See paver patios</a>.</span></li>',
		),
		'services/landscape-design'       => array(
			'and the owner is on site while we build. If something' => 'and <a href="/about/">the owner is on site</a> while we build. If something',
		),
		'services/outdoor-living'         => array(
			'and each piece has room.</p>' => 'and each piece has room. On a sloped yard, a <a href="/services/retaining-walls/">retaining wall</a> can level the space first.</p>',
		),
		'service-areas/gloucester-county' => array(
			'that tie a patio to the house and the yard.</p>' => 'that tie a patio to the house and the yard. See <a href="/services/paver-patios/">how we build paver patios</a>.</p>',
		),
		'service-areas/bridgeton'         => array(
			'plus walkways, steps and <a href="/services/retaining-walls/">retaining walls</a>.</p>' => 'plus walkways, steps and <a href="/services/retaining-walls/">retaining walls</a>. See <a href="/services/paver-patios/">paver patios</a>.</p>',
		),
		'cost-guide'                      => array(
			'<a href="/services/hardscaping/">Paver patios and hardscaping</a>' => '<a href="/services/paver-patios/">Paver patios</a> · <a href="/services/hardscaping/">Hardscaping</a>',
		),
	);
}

/**
 * 1.3.12: first lines that match what people search for (Search Console, Nov 22 to Dec 27, 2026) on the
 * three pages Google shows for them, plus one section each that answers the question behind the search.
 * Runs last, so it works from the text the earlier sets leave behind.
 *
 * @return array Same shape as jimenez_page_wording().
 */
function jimenez_first_line_wording() {
	$mark    = '<mark style="background-color:rgba(0, 0, 0, 0)" class="has-inline-color js-gold-text">';
	$open    = function ( $tone, $extra = '' ) {
		return "<!-- wp:group {\"align\":\"full\",\"className\":\"js-section {$tone}{$extra}\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull js-section {$tone}{$extra}\">";
	};
	$eyebrow = function ( $text ) {
		return "<!-- wp:paragraph {\"className\":\"js-eyebrow\"} -->\n<p class=\"js-eyebrow\">{$text}</p>";
	};
	$checks  = function ( $items ) {
		$out = "<!-- wp:html -->\n<ul class=\"js-checks\">\n";
		foreach ( $items as $item ) {
			$out .= "<li><strong>{$item[0]}</strong><span>{$item[1]}</span></li>\n";
		}
		return $out . "</ul>\n<!-- /wp:html -->\n\n";
	};
	$button  = function ( $text ) {
		return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"#estimate\">{$text}</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons --></div>\n<!-- /wp:group -->\n\n";
	};
	$end     = "\n<!-- /wp:paragraph -->\n\n";

	$where    = $open( 'is-stone', ' js-text' ) . $eyebrow( 'Where we build' );
	$compare  = $open( 'is-dark' ) . $eyebrow( 'Choosing a contractor' ) . $end
		. jimenez_ap_h( 'How to compare patio contractors near you' )
		. jimenez_ap_p( 'Two quotes for the same patio can cover very different work. Ask each contractor these questions before you pick one:' )
		. $checks( array(
			array( 'What goes under the pavers?', 'Ask about the gravel base and how it gets compacted. The base is what keeps a patio flat.' ),
			array( 'Where will the rain go?', 'Water should run away from the house, and never sit under the patio.' ),
			array( 'What does the price include?', 'Get it in writing, with any old patio removal and cleanup listed.' ),
			array( 'Who will be on site?', 'On our jobs, the owner is there while we build.' ),
			array( 'Can I see finished work?', 'Ask for photos of real jobs. Ours are on our <a href="/projects/">projects page</a>.' ),
		) )
		. $button( 'Get my patio quote' );
	$material = $open( 'is-dark' ) . "<!-- wp:columns {\"verticalAlignment\":\"center\",\"align\":\"wide\"} -->\n<div class=\"wp-block-columns alignwide are-vertically-aligned-center\"><!-- wp:column {\"width\":\"52%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:52%\">" . $eyebrow( 'Materials' );
	$repair   = $open( 'is-stone' ) . $eyebrow( 'Deck repair' ) . $end
		. jimenez_ap_h( 'Should you repair or replace your deck?' )
		. jimenez_ap_p( 'It mostly comes down to the frame, the posts and beams you see from underneath. Here is what to look for:' )
		. $checks( array(
			array( 'Loose, cracked or worn boards', 'Usually a repair, as long as the frame under them is solid.' ),
			array( 'A railing or stairs that move', 'Often a repair. Keep people off until it is fixed.' ),
			array( 'Gray or faded wood', 'Refinishing can be enough if the boards are still sound.' ),
			array( 'Soft wood in the posts or beams', 'Press a screwdriver into it. If it sinks in, the wood is rotting and the deck may need to be rebuilt.' ),
			array( 'A gap where the deck meets the house', 'Stay off the deck and have it looked at first.' ),
		) )
		. jimenez_ap_p( 'Not sure what you have? We look at it on a free visit and tell you which one it needs.' )
		. $button( 'Get my deck looked at' );

	// The patio page had 5 links from other pages, Hardscaping 24. These send patio readers to the patio page.
	$patio = ' See <a href="/services/paver-patios/">how we build paver patios</a>.</p>';
	$chip  = '<li><a href="/services/hardscaping/">Paver patios and hardscaping</a></li>';
	$chips = "<li><a href=\"/services/paver-patios/\">Paver patios</a></li>\n<li><a href=\"/services/hardscaping/\">Hardscaping</a></li>";
	$sets  = array();
	foreach ( array( 'pool-decking', 'landscape-lighting', 'water-and-fire-features', 'sod-aeration-overseeding', 'sprinkler-installation', 'snow-removal', 'landscape-design', 'landscaping' ) as $slug ) {
		$sets[ 'services/' . $slug ] = array( $chip => $chips );
	}

	return $sets + array(
		'services/outdoor-living'  => array(
			$chip => $chips,
			'Pavers or stone sized for the furniture. See <a href="/services/hardscaping/">hardscaping</a>.' => 'Pavers or stone sized for the furniture. See <a href="/services/paver-patios/">paver patios</a>.',
		),
		'services/hardscaping'     => array(
			$mark . 'Paver patios</mark> and hardscaping in Bridgeton and South Jersey</h1>' => $mark . 'Hardscaping contractor</mark> in Bridgeton and South Jersey</h1>',
		),
		'services/retaining-walls' => array(
			'matched to your <a href="/services/hardscaping/">patio and walkways</a>.' => 'matched to your <a href="/services/paver-patios/">paver patio</a> and walkways.',
		),
		'service-areas/washington-township' => array(
			'or a new patio laid where there was only lawn.</p>' => 'or a new patio laid where there was only lawn.' . $patio,
		),
		'service-areas/mullica-hill' => array(
			'and we build walkways and steps to match.</p>' => 'and we build walkways and steps to match.' . $patio,
		),
		'service-areas/vineland'   => array(
			'plus walkways, steps and <a href="/services/paver-driveways/">paver driveways</a>.</p>' => 'plus walkways, steps and <a href="/services/paver-driveways/">paver driveways</a>.' . $patio,
		),
		'services/paver-patios'    => array(
			$mark . 'Paver patio</mark> installation in South Jersey</h1>' => $mark . 'Patio contractor</mark> and paver patio installers in South Jersey</h1>',
			'We’re a patio contractor based in Bridgeton. We design and build paver patios in Bridgeton, Vineland, Gloucester County and across South Jersey. The owner is on site for every job.' => 'Looking for a patio contractor near you? We’re patio builders based in Bridgeton. We handle paver patio installation in Bridgeton, Vineland, Gloucester County and across South Jersey. The owner is on site for every job, and the visit and written quote are free.',
			$where => $compare . $where,
		),
		'service-areas/swedesboro' => array(
			'Outdoor living and paver patios in ' . $mark . 'Swedesboro and Woolwich</mark></h1>' => 'Outdoor living and paver patios in ' . $mark . 'Woolwich and Swedesboro, NJ</mark></h1>',
			'Jimenez Scapez designs and builds outdoor living spaces in Swedesboro and Woolwich Township, Gloucester County: paver patios, outdoor kitchens, pergolas, fire pits and pool decks.' => 'We’re an outdoor living company serving Woolwich and Swedesboro. We offer outdoor living design and installation, including outdoor kitchens, fire pits, pergolas, pool decks and paver patios.',
			'">Outdoor living in Swedesboro and Woolwich</h3>' => '">Outdoor kitchens and pergolas in Woolwich and Swedesboro</h3>',
			'A builder’s small patio can be enlarged or replaced.</p>' => 'A builder’s small patio can be enlarged or replaced.' . $patio,
		),
		'services/decks'           => array(
			$mark . 'Composite decks</mark>, deck repair and railings in South Jersey</h1>' => $mark . 'Deck repair</mark>, restoration and composite decks in South Jersey</h1>',
			'We build new composite decks and repair or refinish older ones. We also add or replace railings and stairs. We work on homes in Bridgeton and South Jersey.' => 'We handle deck repair and deck restoration in Swedesboro, Woolwich, Woodstown, Bridgeton and across South Jersey. We also build new composite decks and replace railings and stairs.',
			$material => $repair . $material,
			'<a href="/service-areas/mullica-hill/">Mullica Hill</a> and Woodstown.' => '<a href="/service-areas/mullica-hill/">Mullica Hill</a> and <a href="/service-areas/woodstown/">Woodstown</a>.',
			$chip => $chips,
			'>Transform your backyard with a composite deck</h2>' => '>Get your deck repaired or start a new one</h2>',
			'>Start my new deck</a>' => '>Get my deck quote</a>',
		),
	);
}

/** Home search title and description. Only the known old text is replaced. */
function jimenez_home_search_text() {
	$page = get_post( (int) get_option( 'page_on_front' ) );
	if ( ! $page || 'page' !== $page->post_type ) {
		return array();
	}
	$changed = array();
	$title   = 'Landscaping & Paver Patios South Jersey | Jimenez Scapez';
	$desc    = 'Landscaping, paver patios, decks and outdoor living across South Jersey. The owner is on site while we build. Free site visit and written quote.';
	$old_titles = array( 'Landscaping & Hardscaping in Bridgeton, NJ | Jimenez Scapez', 'Landscaping & Paver Patios Bridgeton NJ | Jimenez Scapez' );
	foreach ( array( '_yoast_wpseo_title', '_jimenez_seo_title' ) as $key ) {
		if ( in_array( (string) get_post_meta( $page->ID, $key, true ), $old_titles, true ) ) {
			update_post_meta( $page->ID, $key, wp_slash( $title ) );
			$changed['title'] = 'home: search title';
		}
	}
	$old = array(
		'Landscape design and hardscaping in Bridgeton, NJ. We design your yard, and the owner is on site while we build it. Free written quote. Hablamos español.',
		'Landscaping in Bridgeton, NJ, plus paver patios, decks and outdoor living across South Jersey. The owner is on site. Get a free written quote.',
	);
	if ( in_array( (string) get_post_meta( $page->ID, '_yoast_wpseo_metadesc', true ), $old, true ) ) {
		update_post_meta( $page->ID, '_yoast_wpseo_metadesc', $desc );
		$changed['desc'] = 'home: search description';
	}
	if ( in_array( $page->post_excerpt, $old, true ) ) {
		wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_excerpt' => $desc ) ) );
		$changed['excerpt'] = 'home: excerpt';
	}
	return array_values( $changed );
}

/** Search descriptions: page path => [ old or list of old, new ]. */
function jimenez_page_descriptions() {
	$area = jimenez_area_pages();
	return array(
		'service-areas/gloucester-county' => array( 'Paver patios, outdoor living, pool decks and landscape design across Gloucester County, NJ, from Mullica Hill to Washington Township. Free estimate.', $area['service-areas/gloucester-county']['desc'] ),
		'service-areas/swedesboro'        => array( array( 'Paver patios, outdoor living and pool decks in Swedesboro and Woolwich Township, Gloucester County. Owner on every job. Free site visit and quote.', 'Paver patios, fire pits and pool decks in Swedesboro and Woolwich Township, Gloucester County. Owner on every job. Free site visit and quote.' ), $area['service-areas/swedesboro']['desc'] ),
	);
}

/** True if a heading that $new would add is already on the page, so the section is there. */
function jimenez_has_new_heading( $content, $old, $new ) {
	preg_match_all( '#<h2 class="wp-block-heading">[^<]+</h2>#', $new, $m );
	foreach ( $m[0] as $heading ) {
		if ( false === strpos( $old, $heading ) && false !== strpos( $content, $heading ) ) {
			return true;
		}
	}
	return false;
}

/**
 * @return string[] What changed, and any text that was not found, for the tests.
 */
function jimenez_apply_page_wording() {
	$changed = array();
	// Saving a page again would strip its SVG icons, so filters stay off until every save is done.
	kses_remove_filters();
	foreach ( array( jimenez_home_region_wording(), jimenez_page_wording(), jimenez_search_wording(), jimenez_home_wording(), jimenez_link_wording(), jimenez_first_line_wording() ) as $set ) {
		foreach ( $set as $path => $pairs ) {
			$page = '' === $path ? get_post( (int) get_option( 'page_on_front' ) ) : get_page_by_path( $path );
			if ( ! $page || 'page' !== $page->post_type ) {
				continue;
			}
			$content = $page->post_content;
			$done    = 0;
			foreach ( $pairs as $old => $new ) {
				// Skip text that is gone, repeated, or already changed.
				if ( 1 === substr_count( $content, $old ) && false === strpos( $content, $new ) && ! jimenez_has_new_heading( $content, $old, $new ) ) {
					$content = str_replace( $old, $new, $content );
					$done++;
				}
			}
			if ( $done ) {
				wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ) );
				$changed[] = ( '' === $path ? 'home' : $path ) . ": {$done} of " . count( $pairs ) . ' wording changes';
			}
		}
	}

	foreach ( jimenez_page_descriptions() as $path => $desc ) {
		$page = get_page_by_path( $path );
		if ( $page && in_array( (string) get_post_meta( $page->ID, '_yoast_wpseo_metadesc', true ), (array) $desc[0], true ) ) {
			update_post_meta( $page->ID, '_yoast_wpseo_metadesc', $desc[1] );
			if ( in_array( $page->post_excerpt, (array) $desc[0], true ) ) {
				wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_excerpt' => $desc[1] ) ) );
			}
			$changed[] = $path . ': search description';
		}
	}
	$changed = array_merge( $changed, jimenez_home_search_text() );
	kses_init(); // Back to what this user normally has.
	return $changed;
}
