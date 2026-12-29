<?php
/**
 * Town, county and service pages built from checked local facts.
 *
 * Each page answers what someone in that town needs: what we build there, what the town
 * asks for before you build, and nearby towns. Numbers and rules come from public sources
 * (U.S. Census, town codes, NJ One Call rules) and are listed in the README.
 *
 * The one-time repair (repairs.php) publishes these pages. An existing page is replaced only
 * while it still holds the unfinished "[Vicente to confirm]" note, and WordPress keeps the old
 * version under Revisions.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const JIMENEZ_AREA_PAGES_VERSION = 1;

/* ---------------------------------------------------------------- Block helpers */

function jimenez_ap_p( $text, $class = '' ) {
	$attr = $class ? ' {"className":"' . $class . '"}' : '';
	$cls  = $class ? ' class="' . $class . '"' : '';
	return "<!-- wp:paragraph{$attr} -->\n<p{$cls}>{$text}</p>\n<!-- /wp:paragraph -->\n\n";
}

function jimenez_ap_h( $text, $level = 2 ) {
	$attr = 2 === $level ? '' : ' {"level":' . $level . '}';
	return "<!-- wp:heading{$attr} -->\n<h{$level} class=\"wp-block-heading\">{$text}</h{$level}>\n<!-- /wp:heading -->\n\n";
}

function jimenez_ap_list( $items, $ordered = false ) {
	$tag  = $ordered ? 'ol' : 'ul';
	$attr = $ordered ? ' {"ordered":true}' : '';
	$out  = "<!-- wp:list{$attr} -->\n<{$tag} class=\"wp-block-list\">";
	foreach ( $items as $item ) {
		$out .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->";
	}
	return $out . "</{$tag}>\n<!-- /wp:list -->\n\n";
}

function jimenez_ap_section( $tone, $inner, $extra = '' ) {
	$cls = trim( "js-section is-{$tone} {$extra}" );
	return "<!-- wp:group {\"align\":\"full\",\"className\":\"{$cls}\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull {$cls}\">" . $inner . "</div>\n<!-- /wp:group -->\n\n";
}

function jimenez_ap_chips( $links ) {
	$out = "<!-- wp:html -->\n<ul class=\"js-chips\">\n";
	foreach ( $links as $label => $url ) {
		$out .= '<li><a href="' . $url . '">' . $label . "</a></li>\n";
	}
	return $out . "</ul>\n<!-- /wp:html -->\n\n";
}

function jimenez_ap_faq( $faqs ) {
	$out = "<!-- wp:group {\"className\":\"js-faq\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group js-faq\">";
	foreach ( $faqs as $qa ) {
		$out .= "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$qa[0]}</summary><!-- wp:paragraph -->\n<p>{$qa[1]}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n";
	}
	return $out . "</div>\n<!-- /wp:group -->\n\n";
}

/* ---------------------------------------------------------------- Page builder */

/**
 * Block markup for one page, in the same layout and classes as the rest of the site.
 *
 * @param array $d Page data from jimenez_area_pages().
 * @return string
 */
function jimenez_area_page_content( $d ) {
	$form_service = empty( $d['form_service'] ) ? '' : ' service="' . $d['form_service'] . '"';
	$c  = "<!-- wp:group {\"align\":\"full\",\"className\":\"js-section is-dark js-hero\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull js-section is-dark js-hero\"><!-- wp:columns {\"verticalAlignment\":\"center\",\"align\":\"wide\"} -->\n<div class=\"wp-block-columns alignwide are-vertically-aligned-center\"><!-- wp:column {\"verticalAlignment\":\"center\",\"width\":\"56%\",\"className\":\"js-enter\"} -->\n<div class=\"wp-block-column is-vertically-aligned-center js-enter\" style=\"flex-basis:56%\"><!-- wp:shortcode -->\n[jimenez_breadcrumbs]\n<!-- /wp:shortcode -->\n\n";
	$c .= jimenez_ap_p( $d['eyebrow'], 'js-eyebrow' );
	$c .= "<!-- wp:heading {\"level\":1} -->\n<h1 class=\"wp-block-heading\">{$d['h1'][0]}<mark style=\"background-color:rgba(0, 0, 0, 0)\" class=\"has-inline-color js-gold-text\">{$d['h1'][1]}</mark>{$d['h1'][2]}</h1>\n<!-- /wp:heading -->\n\n";
	$c .= jimenez_ap_p( $d['lede'], 'js-lede' );
	$c .= "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button {\"className\":\"is-style-outline js-call\"} -->\n<div class=\"wp-block-button is-style-outline js-call\"><a class=\"wp-block-button__link wp-element-button\" href=\"tel:+18565758063\">Call 856-575-8063</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->\n\n";
	$c .= "<!-- wp:html -->\n<div class=\"js-facts js-glass\"><div><strong>Over 5 years</strong><span>building yards in South Jersey</span></div><div><strong>Owner on every job</strong><span>On site while we build</span></div><div><strong>Hablamos español</strong><span>English and Spanish</span></div></div>\n<!-- /wp:html --></div>\n<!-- /wp:column -->\n\n";
	$c .= "<!-- wp:column {\"verticalAlignment\":\"center\",\"width\":\"44%\"} -->\n<div class=\"wp-block-column is-vertically-aligned-center\" style=\"flex-basis:44%\"><!-- wp:group {\"anchor\":\"estimate\",\"className\":\"js-form-card js-glass is-light js-hero-form js-enter-photo\",\"layout\":{\"type\":\"default\"}} -->\n<div id=\"estimate\" class=\"wp-block-group js-form-card js-glass is-light js-hero-form js-enter-photo\"><!-- wp:heading {\"className\":\"is-small\"} -->\n<h2 class=\"wp-block-heading is-small\">Free site visit and written quote</h2>\n<!-- /wp:heading -->\n\n";
	$c .= jimenez_ap_p( 'No obligation. We usually call back the same day on weekdays.', 'js-form-intro' );
	$c .= "<!-- wp:shortcode -->\n[jimenez_estimate_form{$form_service}]\n<!-- /wp:shortcode --></div>\n<!-- /wp:group --></div>\n<!-- /wp:column --></div>\n<!-- /wp:columns --></div>\n<!-- /wp:group -->\n\n";

	// About the place (or the service), with a photo slot that fills itself from a matching project.
	$about = jimenez_ap_p( $d['about_eyebrow'], 'js-eyebrow' ) . jimenez_ap_h( $d['about_h2'] );
	foreach ( $d['about'] as $para ) {
		$about .= jimenez_ap_p( $para );
	}
	$c .= jimenez_ap_section( 'light', "<!-- wp:columns {\"verticalAlignment\":\"center\",\"align\":\"wide\"} -->\n<div class=\"wp-block-columns alignwide are-vertically-aligned-center\"><!-- wp:column {\"width\":\"52%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:52%\">" . $about . "</div>\n<!-- /wp:column -->\n\n<!-- wp:column {\"width\":\"48%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:48%\"><!-- wp:group {\"className\":\"js-photo-slot\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group js-photo-slot\"><!-- wp:paragraph -->\n<p>{$d['photo']}</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group --></div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->" );

	// What we build here: one H3 per service, each a short answer.
	$work = jimenez_ap_p( $d['work_eyebrow'], 'js-eyebrow' ) . jimenez_ap_h( $d['work_h2'] );
	foreach ( $d['work'] as $item ) {
		$work .= jimenez_ap_h( $item[0], 3 ) . jimenez_ap_p( $item[1] );
	}
	$c .= jimenez_ap_section( 'stone', $work, 'js-text' );

	// Before you build: the local rules.
	$before = jimenez_ap_p( 'Before you build', 'js-eyebrow' ) . jimenez_ap_h( $d['before_h2'] );
	if ( ! empty( $d['before_intro'] ) ) {
		$before .= jimenez_ap_p( $d['before_intro'] );
	}
	$before .= jimenez_ap_list( $d['before'], true );
	$c .= jimenez_ap_section( 'light', $before, 'js-text' );

	// Nearby pages.
	$near = jimenez_ap_p( $d['near_eyebrow'], 'js-eyebrow' ) . jimenez_ap_h( $d['near_h2'] );
	if ( ! empty( $d['near_intro'] ) ) {
		$near .= jimenez_ap_p( $d['near_intro'] );
	}
	$c .= jimenez_ap_section( 'stone', $near . jimenez_ap_chips( $d['near'] ), 'js-text' );

	// All services.
	$cards = (string) file_get_contents( __DIR__ . '/area-cards.html' );
	$c .= jimenez_ap_section( 'dark', jimenez_ap_p( 'Services', 'js-eyebrow' ) . jimenez_ap_h( $d['cards_h2'] ) . "<!-- wp:html -->\n" . $cards . "\n<!-- /wp:html -->" );

	// Questions (FAQPage schema comes from this group).
	$c .= jimenez_ap_section( 'light', jimenez_ap_p( 'Questions', 'js-eyebrow' ) . jimenez_ap_h( $d['faq_h2'] ) . jimenez_ap_faq( $d['faq'] ) );

	// Close.
	$c .= jimenez_ap_section( 'dark', jimenez_ap_h( 'Ready to plan your yard?' ) . jimenez_ap_p( 'Call us, or send the form and we’ll call you back.', 'js-lede' ) . "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"#estimate\">Get my free estimate</a></div>\n<!-- /wp:button -->\n\n<!-- wp:button {\"className\":\"is-style-outline js-call\"} -->\n<div class=\"wp-block-button is-style-outline js-call\"><a class=\"wp-block-button__link wp-element-button\" href=\"tel:+18565758063\">Call 856-575-8063</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->" );

	return $c;
}

/* ---------------------------------------------------------------- Shared facts */

function jimenez_ap_811() {
	return 'Call 811 (New Jersey One Call) at least 3 and no more than 10 business days before anyone digs. New Jersey requires it for homeowners too, however shallow the dig, and the call is free.';
}

function jimenez_ap_soil() {
	return 'Planting a new lawn or beds? A soil test tells you what the ground needs. Rutgers Cooperative Extension county offices sell test kits, and the Rutgers Soil Testing Lab runs the test.';
}

/* ---------------------------------------------------------------- The pages */

/**
 * Pages by path. 'parent' is the parent page's path.
 *
 * @return array
 */
function jimenez_area_pages() {
	$pages = array();

	$pages['service-areas/gloucester-county'] = array(
		'parent'        => 'service-areas',
		'title'         => 'Gloucester County',
		'hub'           => array( 'Gloucester County', 'New Jersey' ),
		'seo_title'     => 'Patio Contractor & Installer in Gloucester County, NJ',
		'desc'          => 'Patio contractor for Gloucester County, NJ. Paver patios, outdoor living and pool decks from Mullica Hill to Washington Township. Free estimate.',
		'eyebrow'       => 'Gloucester County, NJ',
		'h1'            => array( 'Patio and landscaping contractor in ', 'Gloucester County', '' ),
		'lede'          => 'Jimenez Scapez is a patio contractor and installer based in Bridgeton. We design and build paver patios, outdoor living spaces, pool decks and planting across Gloucester County, New Jersey. The owner is on site for every job.',
		'about_eyebrow' => 'Local',
		'about_h2'      => 'Gloucester County at a glance',
		'about'         => array(
			'Gloucester County has 302,294 residents (2020 census) in 24 towns, townships and boroughs. Woodbury is the county seat and its oldest town, founded in 1683.',
			'The county runs from older boroughs like Woodbury, Pitman and Swedesboro to neighborhoods built in the last few decades in Washington Township, Woolwich and Harrison Township. An older lot often needs a patio planned around mature trees and existing walks. A newer lot may be an open lawn ready for a patio, planting beds and lighting.',
		),
		'photo'         => 'Photo: a project in Gloucester County',
		'work_eyebrow'  => 'What we build',
		'work_h2'       => 'Patios, outdoor living and design in Gloucester County',
		'work'          => array(
			array( 'Paver patio installation and walkways', 'Interlocking concrete pavers or natural stone, laid on a compacted base built for South Jersey’s freeze and thaw. We also build the walkways, steps and <a href="/services/retaining-walls/">retaining walls</a> that tie a patio to the house and the yard.' ),
			array( 'Outdoor living and pool decks', 'Outdoor kitchens, pergolas, seating walls and <a href="/services/water-and-fire-features/">fire pits</a> planned as one space, and pavers, natural stone or travertine around the pool.' ),
			array( 'Landscape design and planting', 'A plan for the whole yard, drawn by the team that builds it: planting beds, lawn, low-voltage lighting and <a href="/services/sprinkler-installation/">sprinklers</a>.' ),
			array( 'Paver driveways', 'Paver and stone <a href="/services/paver-driveways/">driveways</a> built on a deeper base than a patio, because they carry cars.' ),
		),
		'before_h2'     => 'Before you build in Gloucester County',
		'before_intro'  => 'Each of Gloucester County’s 24 towns sets its own zoning rules, so the steps change from town to town.',
		'before'        => array(
			'Ask your town’s zoning office whether your patio, wall or driveway needs a zoning permit, and whether pavers count toward how much of your lot can be covered.',
			'In Washington Township, the zoning office is in the municipal building at 523 Egg Harbor Road in Sewell.',
			'In Woolwich, the zoning code lets you draw a new patio, walkway or fence by hand on your original property survey for the application. Keep your survey handy.',
			'In the Mullica Hill Historic District, Harrison Township sends permit applications to its Historic Preservation Commission for review first.',
			'If your neighborhood has a homeowners association, get its approval in writing before work starts.',
			jimenez_ap_811(),
		),
		'near_eyebrow'  => 'Towns',
		'near_h2'       => 'Gloucester County towns we work in',
		'near_intro'    => 'We also take jobs in Glassboro, Pitman, Clayton and Williamstown. Not sure we reach your street? Call and ask.',
		'near'          => array(
			'Mullica Hill and Harrison Township' => '/service-areas/mullica-hill/',
			'Washington Township'                => '/service-areas/washington-township/',
			'Swedesboro and Woolwich'            => '/service-areas/swedesboro/',
			'South Harrison'                     => '/service-areas/south-harrison/',
			'All service areas'                  => '/service-areas/',
		),
		'cards_h2'      => 'What we do in Gloucester County',
		'faq_h2'        => 'Gloucester County questions',
		'faq'           => array(
			array( 'Do you work in Gloucester County?', 'Yes. We’re based in Bridgeton and take patio, outdoor living, pool deck and landscape design jobs across Gloucester County, including Mullica Hill, Washington Township, Swedesboro, Woolwich, Glassboro, Pitman, Clayton and Williamstown.' ),
			array( 'Who installs the patio?', 'Our crew does, with the owner on site. We walk your yard, give you the written quote and build the patio, so you deal with one patio builder from the first visit to the last paver.' ),
			array( 'Is the estimate free in Gloucester County too?', 'Yes. The site visit and written quote are free, with no obligation, wherever you are in the county.' ),
			array( 'Do I need a permit for a paver patio in Gloucester County?', 'It depends on your town. Some ask for a zoning permit for a patio, and some count pavers toward lot coverage. Call your town’s zoning office before you build, and ask us at the site visit too.' ),
			array( 'Who do I call before digging?', 'Call 811, New Jersey One Call, 3 to 10 business days before digging. It’s free, and New Jersey requires it for homeowners too.' ),
			array( 'Who will I deal with?', 'The owner, who is on site for every job.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['service-areas/mullica-hill'] = array(
		'parent'        => 'service-areas',
		'title'         => 'Mullica Hill',
		'hub'           => array( 'Mullica Hill', 'Gloucester County' ),
		'seo_title'     => 'Paver Patios & Landscaping in Mullica Hill, NJ | Jimenez Scapez',
		'desc'          => 'Paver patios, outdoor living, pool decks and landscape design in Mullica Hill and Harrison Township, NJ. Owner on every job. Free estimate.',
		'eyebrow'       => 'Mullica Hill, NJ',
		'h1'            => array( 'Landscaping and paver patios in ', 'Mullica Hill', '' ),
		'lede'          => 'Jimenez Scapez designs and builds paver patios, outdoor living spaces and pool decks in Mullica Hill and across Harrison Township, Gloucester County.',
		'about_eyebrow' => 'Local',
		'about_h2'      => 'Mullica Hill and Harrison Township',
		'about'         => array(
			'Mullica Hill is the historic center of Harrison Township in Gloucester County. It has 4,698 residents, and the township as a whole has 13,641 (2020 census).',
			'The Mullica Hill Historic District, on the National Register of Historic Places, takes in the old village center along Main Street. Neighborhoods built over the last few decades surround it.',
			'That mix shapes the work. Near the village, brick tones or natural stone can suit an older house. In a newer neighborhood, the backyard is often open lawn ready for a patio, planting and lighting.',
		),
		'photo'         => 'Photo: a project in Mullica Hill',
		'work_eyebrow'  => 'What we build',
		'work_h2'       => 'Patios, outdoor living and pool decks in Mullica Hill',
		'work'          => array(
			array( 'Paver patios in Mullica Hill', 'Concrete pavers or natural stone on a compacted base with drainage, so the patio keeps its shape through freeze and thaw. You pick the shape, color and pattern, and we build walkways and steps to match.' ),
			array( 'Outdoor living in Mullica Hill', 'Outdoor kitchens, pergolas, seating walls and fire pits, planned together so the space works as one outdoor room.' ),
			array( 'Pool decks in Mullica Hill', 'Pavers, natural stone or travertine around the pool, with the surface pitched so water runs away from the pool and the house.' ),
			array( 'Landscape design in Mullica Hill', 'A plan for the whole yard, drawn by the team that builds it, from planting beds to low-voltage lighting.' ),
		),
		'before_h2'     => 'Before you build in Mullica Hill',
		'before'        => array(
			'In the Mullica Hill Historic District, Harrison Township sends zoning and building permit applications to its Historic Preservation Commission for a review. The township code gives the commission 45 days to report, so plan for that time.',
			'Outside the district, ask Harrison Township’s zoning office whether your patio or wall needs a zoning permit.',
			'If your neighborhood has a homeowners association, get its approval in writing before work starts.',
			jimenez_ap_811(),
		),
		'near_eyebrow'  => 'Nearby',
		'near_h2'       => 'Near Mullica Hill',
		'near'          => array(
			'Gloucester County'       => '/service-areas/gloucester-county/',
			'South Harrison'          => '/service-areas/south-harrison/',
			'Swedesboro and Woolwich' => '/service-areas/swedesboro/',
			'Washington Township'     => '/service-areas/washington-township/',
			'Woodstown and Pilesgrove'=> '/service-areas/woodstown/',
		),
		'cards_h2'      => 'What we do in Mullica Hill',
		'faq_h2'        => 'Mullica Hill questions',
		'faq'           => array(
			array( 'Do you work in Mullica Hill?', 'Yes. We take patio, outdoor living, pool deck and landscape design jobs across Mullica Hill and Harrison Township, within an hour of our base in Bridgeton.' ),
			array( 'My house is in the Mullica Hill Historic District. What should I know?', 'Permit applications in the district go to Harrison Township’s Historic Preservation Commission first. Ask the township what it wants to see, such as materials and placement, before you settle on a design.' ),
			array( 'Is the estimate free?', 'Yes. The site visit and written quote are free, with no obligation.' ),
			array( 'Do you work in South Harrison and Swedesboro too?', 'Yes. See our <a href="/service-areas/gloucester-county/">Gloucester County</a> page for the towns we cover.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['service-areas/woodstown'] = array(
		'parent'        => 'service-areas',
		'title'         => 'Woodstown and Pilesgrove',
		'hub'           => array( 'Woodstown', 'Salem County' ),
		'seo_title'     => 'Deck Repair & Paver Patios in Woodstown, NJ | Jimenez Scapez',
		'desc'          => 'Deck repair, composite decks and paver patios in Woodstown and Pilesgrove, Salem County, NJ. The owner is on every job. Free visit and written quote.',
		'eyebrow'       => 'Woodstown and Pilesgrove, NJ',
		'h1'            => array( 'Deck repair, patios and landscaping in ', 'Woodstown, NJ', '' ),
		'lede'          => 'We repair and build decks, install paver patios and design yards in Woodstown and Pilesgrove Township, Salem County. We’re based in Bridgeton, and the owner is on site for every job.',
		'about_eyebrow' => 'Local',
		'about_h2'      => 'A small borough inside a farming township',
		'about'         => array(
			'Woodstown is a Salem County borough of 3,678 people (2020 census), and Pilesgrove Township surrounds it on every side. Homes in both can have a Woodstown address, but each town has its own zoning office.',
			'In town, lots are smaller and older homes set the style, so a deck or patio has to fit the house and the lot lines. Out in Pilesgrove, properties are bigger and more rural, with more room for a patio, a fire pit or a long walkway.',
		),
		'photo'         => 'Photo: a project in Woodstown',
		'work_eyebrow'  => 'What we build',
		'work_h2'       => 'Decks, patios and yards in Woodstown and Pilesgrove',
		'work'          => array(
			array( 'Deck repair in Woodstown', 'We fix loose boards, worn sections, railings and stairs, and refinish older wood decks. We look at the frame first and tell you if the deck is worth repairing. See <a href="/services/decks/">how to tell if a deck needs repair or replacing</a>.' ),
			array( 'New composite decks', 'When a deck is past repair, we build a new one with composite boards, which don’t need staining every couple of years the way wood does.' ),
			array( 'Paver patios in Woodstown', 'Concrete pavers or natural stone on a compacted base with drainage. An old concrete slab can come out first. See <a href="/services/paver-patios/">how we build paver patios</a>.' ),
			array( 'Landscape design and planting', 'A plan for the whole yard, drawn by the team that builds it, with planting beds, lawn, walkways and <a href="/services/landscape-lighting/">lighting</a>.' ),
		),
		'before_h2'     => 'Before you build in Woodstown or Pilesgrove',
		'before'        => array(
			'Know which town you are in. A Woodstown mailing address can be in the borough or in Pilesgrove Township, and you ask your own town about permits.',
			'In the borough, the zoning office lists decks, patios and pavers among the projects that need zoning approval before work starts. It asks for a survey or site plan showing the change, so find your property survey early.',
			'Repairing a deck? Replacing the posts, joists or stair supports needs a construction permit in the borough. Ask the construction office before that work starts.',
			jimenez_ap_811(),
		),
		'near_eyebrow'  => 'Nearby',
		'near_h2'       => 'Near Woodstown',
		'near'          => array(
			'Swedesboro and Woolwich' => '/service-areas/swedesboro/',
			'Mullica Hill'            => '/service-areas/mullica-hill/',
			'Bridgeton'               => '/service-areas/bridgeton/',
		),
		'cards_h2'      => 'What we do in Woodstown',
		'faq_h2'        => 'Woodstown questions',
		'faq'           => array(
			array( 'Do you repair decks in Woodstown?', 'Yes. We repair boards, railings and stairs and refinish older decks in Woodstown and Pilesgrove Township. If the frame has rotted, we tell you and price a new deck.' ),
			array( 'Do I need a permit for a deck or patio in Woodstown?', 'In the borough, plan on zoning approval first, since its zoning office lists decks, patios and pavers. A new deck usually needs a construction permit too. In Pilesgrove Township, call the township’s zoning officer.' ),
			array( 'Is the estimate free?', 'Yes. The site visit and written quote are free, with no obligation.' ),
			array( 'Who will I deal with?', 'The owner, who is on site for every job.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['service-areas/washington-township'] = array(
		'parent'        => 'service-areas',
		'title'         => 'Washington Township',
		'hub'           => array( 'Washington Township', 'Gloucester County' ),
		'seo_title'     => 'Paver Patios, Washington Township NJ | Jimenez Scapez',
		'desc'          => 'Paver patios, outdoor living and landscape design in Washington Township, Gloucester County (Sewell, Turnersville). Owner on site. Free estimate.',
		'eyebrow'       => 'Washington Township, Gloucester County',
		'h1'            => array( 'Landscaping and paver patios in ', 'Washington Township', '' ),
		'lede'          => 'Jimenez Scapez designs and builds paver patios, outdoor living spaces and planting in Washington Township, Gloucester County, including homes with Sewell and Turnersville addresses.',
		'about_eyebrow' => 'Local',
		'about_h2'      => 'Washington Township, Gloucester County',
		'about'         => array(
			'Washington Township is one of the largest towns in Gloucester County, with 48,677 residents (2020 census) on about 21 square miles. Homes here may have a Sewell or Turnersville mailing address.',
			'New Jersey has several Washington Townships. This page is for the one in Gloucester County.',
			'Jobs we take on here include replacing a cracked concrete patio with pavers, rebuilding front steps and walkways, and adding an outdoor kitchen or fire pit to an existing patio.',
		),
		'photo'         => 'Photo: a project in Washington Township',
		'work_eyebrow'  => 'What we build',
		'work_h2'       => 'Patios, outdoor living and design in Washington Township',
		'work'          => array(
			array( 'Paver patios in Washington Township', 'Concrete pavers or natural stone on a compacted base with drainage. An old concrete slab can be broken out and replaced, or a new patio laid where there was only lawn.' ),
			array( 'Outdoor living in Washington Township', 'Outdoor kitchens, pergolas, seating walls and fire pits, planned as one space with the patio.' ),
			array( 'Landscape design in Washington Township', 'A plan for the whole yard: planting beds, lawn, <a href="/services/landscape-lighting/">landscape lighting</a> and walkways, drawn by the team that builds it.' ),
			array( 'Walkways, steps and walls', 'Front walks, steps where the yard changes height, and <a href="/services/retaining-walls/">retaining walls</a> to level a sloped yard.' ),
		),
		'before_h2'     => 'Before you build in Washington Township',
		'before'        => array(
			'Ask the township’s zoning office, in the municipal building at 523 Egg Harbor Road in Sewell, whether your patio, wall or fence needs a zoning permit.',
			'If a tree has to come down for the project, ask about the township’s tree permit first.',
			'If your neighborhood has a homeowners association, get its approval in writing before work starts.',
			jimenez_ap_811(),
		),
		'near_eyebrow'  => 'Nearby',
		'near_h2'       => 'Near Washington Township',
		'near'          => array(
			'Gloucester County'                  => '/service-areas/gloucester-county/',
			'Mullica Hill and Harrison Township' => '/service-areas/mullica-hill/',
			'Swedesboro and Woolwich'            => '/service-areas/swedesboro/',
		),
		'cards_h2'      => 'What we do in Washington Township',
		'faq_h2'        => 'Washington Township questions',
		'faq'           => array(
			array( 'Which Washington Township do you serve?', 'The one in Gloucester County, including Sewell and Turnersville addresses.' ),
			array( 'Do I need a permit for a patio in Washington Township?', 'Ask the township’s zoning office at 523 Egg Harbor Road, Sewell, before you build. Rules depend on the size and placement of the patio, wall or fence.' ),
			array( 'Is the estimate free?', 'Yes. The site visit and written quote are free, with no obligation.' ),
			array( 'Who will I deal with?', 'The owner, who is on site for every job.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['service-areas/swedesboro'] = array(
		'parent'        => 'service-areas',
		'title'         => 'Swedesboro and Woolwich',
		'hub'           => array( 'Swedesboro and Woolwich Township', 'Gloucester County' ),
		'seo_title'     => 'Outdoor Living & Patios in Woolwich & Swedesboro, NJ',
		'desc'          => 'Outdoor kitchens, pergolas, fire pits and paver patios in Swedesboro and Woolwich Township, NJ. Owner on every job. Free site visit and quote.',
		'eyebrow'       => 'Swedesboro and Woolwich, NJ',
		'h1'            => array( 'Outdoor living and paver patios in ', 'Swedesboro and Woolwich', '' ),
		'lede'          => 'Jimenez Scapez designs and builds outdoor living spaces in Swedesboro and Woolwich Township, Gloucester County: paver patios, outdoor kitchens, pergolas, fire pits and pool decks.',
		'about_eyebrow' => 'Local',
		'about_h2'      => 'A borough and a fast-growing township',
		'about'         => array(
			'Swedesboro is a small borough next to Woolwich Township in western Gloucester County. They share a name on the map but they are two towns, each with its own zoning office.',
			'Woolwich grew faster than any other town in New Jersey in the 2000s: its population nearly tripled between 2000 and 2007, according to the state Department of Agriculture. The Census Bureau estimated 13,839 residents in 2023.',
			'With that much recent building, many homes here sit on newer lots, where the backyard is a blank lawn ready for a patio, a pool deck or an outdoor kitchen.',
		),
		'photo'         => 'Photo: a project in Swedesboro or Woolwich',
		'work_eyebrow'  => 'What we build',
		'work_h2'       => 'Patios, outdoor living and pool decks in Swedesboro and Woolwich',
		'work'          => array(
			array( 'Paver patios in Swedesboro and Woolwich', 'Concrete pavers or natural stone on a compacted base with drainage, shaped to the house and the yard. A builder’s small patio can be enlarged or replaced.' ),
			array( 'Outdoor living in Swedesboro and Woolwich', 'An outdoor kitchen gives you a grill station and counters for cooking outside. A pergola puts shade over the patio. We plan them with the seating walls, lighting and fire pit as one space, so the patio underneath is the right size for all of it. See <a href="/services/outdoor-living/">outdoor kitchens and pergolas</a>.' ),
			array( 'Fire pit installation in Swedesboro and Woolwich', 'A fire pit is open all around, so people sit in a circle, and it is a smaller job than an outdoor fireplace. We can build one into a new patio, often with a seating wall. See our <a href="/services/water-and-fire-features/">fire pits and outdoor fireplaces</a>.' ),
			array( 'Pool decks in Swedesboro and Woolwich', 'Pavers, natural stone or travertine around the pool, pitched so water runs away from the pool and the house.' ),
			array( 'Decks and deck repair in Swedesboro and Woolwich', 'We build new composite decks, and we repair and refinish older ones, including railings and stairs. See <a href="/services/decks/">decks and deck repair</a>.' ),
			array( 'Planting and lighting', 'Planting beds, lawn and low-voltage <a href="/services/landscape-lighting/">landscape lighting</a> to finish a new yard.' ),
		),
		'before_h2'     => 'Before you build in Swedesboro or Woolwich',
		'before'        => array(
			'Know which town you are in. Swedesboro is its own borough, so ask the borough, not Woolwich, about permits.',
			'In Woolwich, the zoning code lets you draw a new patio, walkway or fence by hand on your original property survey for the application. Find your survey before you start.',
			'Planning a fire pit? Ask your town’s fire official about the rules for backyard fires before you pick the spot.',
			'If your neighborhood has a homeowners association, get its approval in writing before work starts.',
			jimenez_ap_811(),
		),
		'near_eyebrow'  => 'Nearby',
		'near_h2'       => 'Near Swedesboro and Woolwich',
		'near'          => array(
			'Gloucester County'                  => '/service-areas/gloucester-county/',
			'Mullica Hill and Harrison Township' => '/service-areas/mullica-hill/',
			'Woodstown and Pilesgrove'           => '/service-areas/woodstown/',
		),
		'cards_h2'      => 'What we do in Swedesboro and Woolwich',
		'faq_h2'        => 'Swedesboro and Woolwich questions',
		'faq'           => array(
			array( 'Do you work in Swedesboro and Woolwich?', 'Yes. We take patio, outdoor living, pool deck and landscape design jobs in both.' ),
			array( 'Do you build outdoor kitchens and pergolas in Woolwich?', 'Yes, along with fire pits, seating walls and the patio underneath. One company designs and builds the whole outdoor living space.' ),
			array( 'Do you install fire pits in Swedesboro and Woolwich?', 'Yes. We build fire pits on their own or as part of a new patio, often with a seating wall.' ),
			array( 'What do I need for a patio permit in Woolwich?', 'Ask the Woolwich zoning officer. The township code lets you draw the new patio by hand on your original property survey, so have the survey ready.' ),
			array( 'Is the estimate free?', 'Yes. The site visit and written quote are free, with no obligation.' ),
			array( 'Who will I deal with?', 'The owner, who is on site for every job.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['service-areas/vineland'] = array(
		'parent'        => 'service-areas',
		'title'         => 'Vineland',
		'hub'           => array( 'Vineland', 'Cumberland County' ),
		'seo_title'     => 'Paver Patios & Landscaping in Vineland, NJ | Jimenez Scapez',
		'desc'          => 'Paver patios, lawns, sprinklers, outdoor living and snow removal in Vineland, NJ, a short drive from our Bridgeton base. Owner on site. Free estimate.',
		'eyebrow'       => 'Vineland, NJ',
		'h1'            => array( 'Landscaping and paver patios in ', 'Vineland', '' ),
		'lede'          => 'Vineland is a short drive from our base in Bridgeton. Patios, planting, lawns, sprinklers and outdoor living, designed and built by one team.',
		'about_eyebrow' => 'Local',
		'about_h2'      => 'From in-town lots to big properties',
		'about'         => array(
			'Vineland covers about 69 square miles, more than any other city in New Jersey. Yards range from small in-town lots to wide rural properties.',
			'A small backyard and a wide-open property need different plans: a compact patio and planting bed in town, or longer walkways, lighting, sprinklers and lawn on a bigger lot.',
		),
		'photo'         => 'Photo: a project in Vineland',
		'work_eyebrow'  => 'What we build',
		'work_h2'       => 'Patios, lawns and outdoor living in Vineland',
		'work'          => array(
			array( 'Paver patios in Vineland', 'Concrete pavers or natural stone on a compacted base with drainage, built for South Jersey’s freeze and thaw, plus walkways, steps and <a href="/services/paver-driveways/">paver driveways</a>.' ),
			array( 'Lawns and sprinklers in Vineland', 'New lawns from <a href="/services/sod-aeration-overseeding/">sod or seed</a>, and <a href="/services/sprinkler-installation/">sprinkler and irrigation systems</a> installed, repaired and winterized.' ),
			array( 'Outdoor living in Vineland', 'Outdoor kitchens, pergolas, seating walls and fire pits, planned as one space.' ),
			array( 'Snow removal in Vineland', 'Home driveways and business lots cleared and salted, on a seasonal contract or per storm. See <a href="/snow-plowing-cost-contract-or-per-storm/">contract or per storm</a>.' ),
		),
		'before_h2'     => 'Before you build in Vineland',
		'before'        => array(
			'Vineland’s zoning checklist asks for the size and location of the new work and its distance from your property lines. Have a plot plan or survey ready.',
			'The city’s zoning office decides on a complete zoning permit application within 10 business days. Check the current fee on the city’s zoning checklist.',
			jimenez_ap_811(),
			jimenez_ap_soil(),
		),
		'near_eyebrow'  => 'Nearby',
		'near_h2'       => 'Near Vineland',
		'near'          => array(
			'Bridgeton'         => '/service-areas/bridgeton/',
			'Millville'         => '/service-areas/millville/',
			'Cumberland County' => '/service-areas/cumberland-county/',
			'Gloucester County' => '/service-areas/gloucester-county/',
		),
		'cards_h2'      => 'What we do in Vineland',
		'faq_h2'        => 'Vineland questions',
		'faq'           => array(
			array( 'Do you work in Vineland?', 'Yes. We come from Bridgeton, a short drive away.' ),
			array( 'Do I need a zoning permit for a patio in Vineland?', 'Ask Vineland’s zoning office before you build. Its checklist asks for the size, the location and the distance from your property lines.' ),
			array( 'Do you plow snow in Vineland?', 'Yes. Home driveways and business lots, on a seasonal contract or per storm.' ),
			array( 'Is the estimate free?', 'Yes. The site visit and written quote are free, with no obligation.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['service-areas/bridgeton'] = array(
		'parent'        => 'service-areas',
		'title'         => 'Bridgeton',
		'hub'           => array( 'Bridgeton', 'Cumberland County' ),
		'seo_title'     => 'Paver Patios & Outdoor Living in Bridgeton, NJ | Jimenez Scapez',
		'desc'          => 'Paver patios, planting, lawns and outdoor living in Bridgeton, NJ, our home base. The owner is on site for every job. Free site visit and quote.',
		'eyebrow'       => 'Bridgeton, NJ',
		'h1'            => array( 'Patios, planting and outdoor living in ', 'Bridgeton', '' ),
		'lede'          => 'Bridgeton is our home base. We design and build patios, planting beds, lawns and outdoor living spaces here, and the owner is on site for every job.',
		'about_eyebrow' => 'Local',
		'about_h2'      => 'Our home town',
		'about'         => array(
			'Bridgeton is the county seat of Cumberland County. The Bridgeton Historic District, on the National Register of Historic Places, is the largest historic district in New Jersey, with about 2,000 buildings across roughly a quarter of the city.',
			'Older homes in the district and newer homes outside it need different things. An older house may suit brick tones and natural stone; a newer one may want a clean paver patio and simple planting.',
		),
		'photo'         => 'Photo: a project in Bridgeton',
		'work_eyebrow'  => 'What we build',
		'work_h2'       => 'Patios, lawns and outdoor living in Bridgeton',
		'work'          => array(
			array( 'Paver installation and patios in Bridgeton', 'Concrete pavers or natural stone on a compacted base with drainage, plus walkways, steps and <a href="/services/retaining-walls/">retaining walls</a>.' ),
			array( 'Lawns and planting in Bridgeton', 'New planting beds and lawns, then mowing and seasonal upkeep. See <a href="/services/landscaping/">landscaping and lawn care</a>.' ),
			array( 'Outdoor living in Bridgeton', 'Outdoor kitchens, pergolas, seating walls and fire pits, planned as one space.' ),
			array( 'Sprinklers and lighting', '<a href="/services/sprinkler-installation/">Sprinkler and irrigation systems</a> and low-voltage <a href="/services/landscape-lighting/">landscape lighting</a>.' ),
		),
		'before_h2'     => 'Before you build in Bridgeton',
		'before'        => array(
			'If your home is in the historic district, ask the city whether exterior work needs a review before you start.',
			'Ask the city’s zoning office whether your patio, wall or driveway needs a zoning permit.',
			jimenez_ap_811(),
			jimenez_ap_soil(),
		),
		'near_eyebrow'  => 'Nearby',
		'near_h2'       => 'Near Bridgeton',
		'near'          => array(
			'Vineland'          => '/service-areas/vineland/',
			'Millville'         => '/service-areas/millville/',
			'Upper Deerfield'   => '/service-areas/upper-deerfield/',
			'Cumberland County' => '/service-areas/cumberland-county/',
			'Gloucester County' => '/service-areas/gloucester-county/',
		),
		'cards_h2'      => 'What we do in Bridgeton',
		'faq_h2'        => 'Bridgeton questions',
		'faq'           => array(
			array( 'Where are you based?', 'Bridgeton, NJ. Most of our jobs are in Cumberland County, and we also work in Salem, Gloucester and Burlington counties.' ),
			array( 'What are your hours?', 'Monday to Friday, 7am to 5pm.' ),
			array( 'Is the estimate free?', 'Yes. The site visit and written quote are free, with no obligation.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['services/retaining-walls'] = array(
		'parent'        => 'services',
		'title'         => 'Retaining walls',
		'form_service'  => 'hardscaping',
		'seo_title'     => 'Retaining Walls in South Jersey | Jimenez Scapez',
		'desc'          => 'Retaining walls that level a sloped yard, built with drainage behind them. Bridgeton, Vineland and Gloucester County, NJ. Free site visit and quote.',
		'eyebrow'       => 'Retaining walls',
		'h1'            => array( '', 'Retaining walls', ' in South Jersey' ),
		'lede'          => 'We build retaining walls that hold back a slope or level out part of your yard, in Bridgeton, Vineland, Gloucester County and across South Jersey. The owner is on site for every job.',
		'about_eyebrow' => 'How they work',
		'about_h2'      => 'What makes a retaining wall last?',
		'about'         => array(
			'A retaining wall holds back soil, and wet soil is heavy. Water that builds up behind a wall pushes on it, and in a South Jersey winter it freezes and expands too.',
			'That is why the part you can’t see matters most: a compacted base under the first course, gravel behind the wall so water can drain, and a way for that water to get out.',
		),
		'photo'         => 'Photo: a retaining wall you built',
		'work_eyebrow'  => 'Uses',
		'work_h2'       => 'When a retaining wall helps',
		'work'          => array(
			array( 'Level a sloped yard', 'Turn a slope into a flat area for a patio, a lawn or a play space.' ),
			array( 'Raised planting beds', 'A low wall holds soil for a planting bed at a comfortable height.' ),
			array( 'Seating walls', 'A wall at sitting height around a patio or fire pit doubles as seating. See <a href="/services/outdoor-living/">outdoor living</a>.' ),
			array( 'Steps where the yard changes height', 'Block or stone steps built into the wall, matched to your <a href="/services/hardscaping/">patio and walkways</a>.' ),
		),
		'before_h2'     => 'Before you build a retaining wall',
		'before'        => array(
			'Ask your town’s zoning or construction office about height limits. A taller wall may need a permit and an engineered design.',
			'Think about where water goes. A wall changes how rain runs across your yard and your neighbor’s.',
			jimenez_ap_811(),
		),
		'near_eyebrow'  => 'Where we build',
		'near_h2'       => 'Retaining walls near you',
		'near'          => array(
			'Bridgeton'          => '/service-areas/bridgeton/',
			'Vineland'           => '/service-areas/vineland/',
			'Gloucester County'  => '/service-areas/gloucester-county/',
			'Mullica Hill'       => '/service-areas/mullica-hill/',
			'Washington Township'=> '/service-areas/washington-township/',
		),
		'cards_h2'      => 'More of what we do',
		'faq_h2'        => 'Retaining wall questions',
		'faq'           => array(
			array( 'How much does a retaining wall cost?', 'It depends on the length, the height, the material and how much digging and drainage the site needs, so we give you a written price after a free site visit.' ),
			array( 'Do I need a permit for a retaining wall?', 'It depends on your town and the wall’s height. Ask your zoning or construction office before you build.' ),
			array( 'Can a retaining wall be part of a patio?', 'Yes. Walls often level the ground for a patio or wrap around it as seating.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['services/paver-driveways'] = array(
		'parent'        => 'services',
		'title'         => 'Paver driveways',
		'form_service'  => 'hardscaping',
		'seo_title'     => 'Paver Driveways in South Jersey | Jimenez Scapez',
		'desc'          => 'Paver and stone driveways on a deep, compacted base built for car weight. Bridgeton, Vineland and Gloucester County, NJ. Free site visit and quote.',
		'eyebrow'       => 'Paver driveways',
		'h1'            => array( '', 'Paver driveways', ' in South Jersey' ),
		'lede'          => 'We build paver and stone driveways in Bridgeton, Vineland, Gloucester County and across South Jersey. The owner is on site for every job.',
		'about_eyebrow' => 'How they work',
		'about_h2'      => 'Why does a driveway need a deeper base than a patio?',
		'about'         => array(
			'A driveway carries the weight of cars, turning and braking, day after day. The base under the pavers has to be deeper and better compacted than a patio’s, with an edge that keeps the pavers from creeping.',
			'Pavers are laid as separate units, so a section can be lifted and reset later, for example after a repair to a line below, instead of cutting out a slab.',
		),
		'photo'         => 'Photo: a paver driveway you built',
		'work_eyebrow'  => 'Options',
		'work_h2'       => 'Paver driveway options',
		'work'          => array(
			array( 'Full paver driveway', 'The whole driveway in concrete pavers or stone, in the pattern and color you pick.' ),
			array( 'Borders and aprons', 'A paver border or apron that dresses up an existing driveway.' ),
			array( 'Walkways to match', 'A <a href="/services/hardscaping/">walkway and steps</a> from the driveway to the front door, in the same pavers.' ),
		),
		'before_h2'     => 'Before you build a paver driveway',
		'before'        => array(
			'Ask your town’s zoning office whether a new or wider driveway needs a zoning permit and whether it counts toward lot coverage.',
			'Removing an old asphalt or concrete driveway is part of the job, and it changes the price.',
			jimenez_ap_811(),
		),
		'near_eyebrow'  => 'Where we build',
		'near_h2'       => 'Paver driveways near you',
		'near'          => array(
			'Vineland'           => '/service-areas/vineland/',
			'Bridgeton'          => '/service-areas/bridgeton/',
			'Gloucester County'  => '/service-areas/gloucester-county/',
			'Mullica Hill'       => '/service-areas/mullica-hill/',
			'Swedesboro and Woolwich' => '/service-areas/swedesboro/',
		),
		'cards_h2'      => 'More of what we do',
		'faq_h2'        => 'Paver driveway questions',
		'faq'           => array(
			array( 'How much does a paver driveway cost?', 'It depends on the size, the base the ground needs, removing the old driveway, and the paver and pattern you pick. We give you a written price after a free site visit.' ),
			array( 'Do I need a permit for a paver driveway?', 'It depends on your town. Ask the zoning office before you build, especially if the driveway gets wider.' ),
			array( 'Can you match my patio or walkway?', 'Yes. We can lay the driveway, walkway and patio in the same pavers.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	$pages['services/paver-patios'] = array(
		'parent'        => 'services',
		'title'         => 'Paver patios',
		'form_service'  => 'hardscaping',
		'seo_title'     => 'Paver Patio Installers in South Jersey | Jimenez Scapez',
		'desc'          => 'Paver patio installation in Bridgeton, Vineland and Gloucester County, NJ. Concrete pavers or natural stone. Free site visit and written quote.',
		'eyebrow'       => 'Paver patios',
		'h1'            => array( '', 'Paver patio', ' installation in South Jersey' ),
		'lede'          => 'We’re a patio contractor based in Bridgeton. We design and build paver patios in Bridgeton, Vineland, Gloucester County and across South Jersey. The owner is on site for every job.',
		'about_eyebrow' => 'How it’s built',
		'about_h2'      => 'How is a paver patio built to last?',
		'about'         => array(
			'A paver patio is built in layers. Under the pavers sits a bed of sand, and under that a compacted gravel base. An edge restraint holds the outside pavers in place, and sand swept into the joints locks them together.',
			'The surface is pitched so rain runs away from the house. In a South Jersey winter, water that stays under a patio freezes, expands and pushes pavers out of line, so base and drainage matter as much as the stone on top.',
		),
		'photo'         => 'Photo: a paver patio you built',
		'work_eyebrow'  => 'Plan it',
		'work_h2'       => 'Choosing your patio',
		'work'          => array(
			array( 'What size should a patio be?', 'Start with what goes on it. As a rough guide, a table and four chairs need about 10 by 10 feet. A grill, a dining table and a place to sit need noticeably more room.' ),
			array( 'Pavers or natural stone?', 'Concrete pavers come in many shapes and colors, and a damaged one can be swapped out. Natural stone and travertine have their own look and feel.' ),
			array( 'Replacing an old patio', 'We can take out an old concrete patio or walk first. Removal adds a step to the job and changes the price.' ),
			array( 'Walls, steps and walkways', 'A sloped yard may need a <a href="/services/retaining-walls/">retaining wall</a> or steps. We can carry the same pavers into a walkway or a <a href="/services/paver-driveways/">paver driveway</a>.' ),
			array( 'Room to add on', 'Tell us if you want a <a href="/services/water-and-fire-features/">fire pit</a>, seating wall or <a href="/services/outdoor-living/">outdoor kitchen</a> later, so the patio is planned with space for it.' ),
		),
		'before_h2'     => 'Before you build a paver patio',
		'before'        => array(
			'Ask your town’s zoning office whether your patio needs a zoning permit, and whether pavers count toward how much of your lot can be covered.',
			'If your neighborhood has a homeowners association, get its approval in writing.',
			jimenez_ap_811(),
		),
		'near_eyebrow'  => 'Where we build',
		'near_h2'       => 'Paver patios near you',
		'near'          => array(
			'Bridgeton'               => '/service-areas/bridgeton/',
			'Vineland'                => '/service-areas/vineland/',
			'Gloucester County'       => '/service-areas/gloucester-county/',
			'Mullica Hill'            => '/service-areas/mullica-hill/',
			'Washington Township'     => '/service-areas/washington-township/',
			'Swedesboro and Woolwich' => '/service-areas/swedesboro/',
		),
		'cards_h2'      => 'More of what we do',
		'faq_h2'        => 'Paver patio questions',
		'faq'           => array(
			array( 'How much does a paver patio cost?', 'It depends on the size, the paver or stone, any old patio to remove, the slope and how easily equipment can reach the spot. We give you a written price after a free site visit. Our <a href="/cost-guide/">cost guide</a> explains each one.' ),
			array( 'How long does a patio take to build?', 'It depends on the size, the ground and the weather. We talk through timing when we visit.' ),
			array( 'Is the site visit free?', 'Yes. The visit and written quote are free, with no obligation.' ),
			array( '¿Hablan español?', 'Sí. Our team works in English and Spanish.' ),
		),
	);

	return $pages;
}

/* ---------------------------------------------------------------- Publishing */

/**
 * Create or update the pages above. Returns what changed.
 *
 * @return string[]
 */
function jimenez_apply_area_pages() {
	$changed = array();
	// The cards hold SVG icons; keep them as written even for a user without unfiltered_html.
	kses_remove_filters();
	foreach ( jimenez_area_pages() as $path => $d ) {
		$page = get_page_by_path( $path );
		if ( $page && (int) get_post_meta( $page->ID, '_jimenez_area_version', true ) >= JIMENEZ_AREA_PAGES_VERSION ) {
			continue;
		}
		if ( $page && false === strpos( $page->post_content, 'js-confirm' ) ) {
			$changed[] = $path . ': kept as is (already finished by hand)';
			update_post_meta( $page->ID, '_jimenez_area_version', JIMENEZ_AREA_PAGES_VERSION );
			continue;
		}
		$content = jimenez_area_page_content( $d );
		if ( $page ) {
			wp_update_post( array( 'ID' => $page->ID, 'post_content' => $content, 'post_excerpt' => $d['desc'] ) );
			$id = $page->ID;
			$changed[] = $path . ': rewritten';
		} else {
			$parent = get_page_by_path( $d['parent'] );
			if ( ! $parent ) {
				continue;
			}
			$id = wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_parent'  => $parent->ID,
				'post_name'    => basename( $path ),
				'post_title'   => $d['title'],
				'post_excerpt' => $d['desc'],
				'post_content' => $content,
				'menu_order'   => 0,
			) );
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			$tmpl = get_page_template_slug( $parent->ID );
			if ( $tmpl ) {
				update_post_meta( $id, '_wp_page_template', $tmpl );
			}
			$changed[] = $path . ': created';
		}
		update_post_meta( $id, '_yoast_wpseo_title', $d['seo_title'] );
		update_post_meta( $id, '_yoast_wpseo_metadesc', $d['desc'] );
		update_post_meta( $id, '_jimenez_seo_title', $d['seo_title'] );
		update_post_meta( $id, '_jimenez_area_version', JIMENEZ_AREA_PAGES_VERSION );
		if ( ! empty( $d['hub'] ) ) {
			update_post_meta( $id, '_jimenez_hub_area', $d['hub'][0] );
			update_post_meta( $id, '_jimenez_hub_in', $d['hub'][1] );
		}
		delete_post_meta( $id, '_jimenez_noindex' );
		delete_post_meta( $id, '_yoast_wpseo_meta-robots-noindex' );
	}
	kses_init_filters();
	return $changed;
}

/**
 * Small text fixes on existing pages: the Gloucester County link on Service areas, and the
 * word "irrigation" on the sprinkler page. Each only runs while the old text is still there.
 *
 * @return string[]
 */
function jimenez_apply_link_fixes() {
	$changed = array();
	kses_remove_filters();

	$areas = get_page_by_path( 'service-areas' );
	if ( $areas && false === strpos( $areas->post_content, '/service-areas/gloucester-county/' ) ) {
		$c = $areas->post_content;
		$c = preg_replace( '#href="/service-areas/mullica-hill/">(<span class="js-card-icon">.*?<h3>Gloucester County</h3>)<p>Mullica Hill, Swedesboro, Woolwich,#s', 'href="/service-areas/gloucester-county/">$1<p>Mullica Hill, Washington Township, Swedesboro, Woolwich,', $c, 1 );
		$c = str_replace( '<h3>Gloucester County</h3><p>Mullica Hill, Washington Township, Swedesboro, Woolwich, Glassboro, Pitman, Clayton, Williamstown.</p><span class="js-card-more">Mullica Hill</span>', '<h3>Gloucester County</h3><p>Mullica Hill, Washington Township, Swedesboro, Woolwich, Glassboro, Pitman, Clayton, Williamstown.</p><span class="js-card-more">Gloucester County</span>', $c );
		$c = str_replace( '<li><a href="/service-areas/cumberland-county/">Cumberland County</a></li>', "<li><a href=\"/service-areas/cumberland-county/\">Cumberland County</a></li>\n<li><a href=\"/service-areas/gloucester-county/\">Gloucester County</a></li>", $c );
		if ( $c !== $areas->post_content ) {
			wp_update_post( array( 'ID' => $areas->ID, 'post_content' => $c ) );
			$changed[] = 'service-areas: Gloucester County links';
		}
	}

	$sprinkler = get_page_by_path( 'services/sprinkler-installation' );
	if ( $sprinkler && false === stripos( $sprinkler->post_content, 'irrigation' ) ) {
		$c = str_replace(
			array( 'installation, repair and winterizing in South Jersey</h1>', 'We install new sprinkler systems for lawns and beds.' ),
			array( 'and irrigation installation, repair and winterizing in South Jersey</h1>', 'We install new sprinkler and irrigation systems for lawns and beds.' ),
			$sprinkler->post_content
		);
		if ( $c !== $sprinkler->post_content ) {
			wp_update_post( array( 'ID' => $sprinkler->ID, 'post_content' => $c ) );
			$changed[] = 'services/sprinkler-installation: irrigation wording';
		}
		$title = (string) get_post_meta( $sprinkler->ID, '_yoast_wpseo_title', true );
		if ( '' === $title || false === stripos( $title, 'irrigation' ) ) {
			update_post_meta( $sprinkler->ID, '_yoast_wpseo_title', 'Sprinkler Installation, South Jersey | Jimenez Scapez' );
			update_post_meta( $sprinkler->ID, '_jimenez_seo_title', 'Sprinkler Installation, South Jersey | Jimenez Scapez' );
			$changed[] = 'services/sprinkler-installation: search title';
		}
	}

	kses_init_filters();
	return $changed;
}
