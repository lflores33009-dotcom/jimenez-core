<?php
/**
 * 1.3.5: the site speaks as "we". Saved pages used to say "Vicente will call you back"; each known
 * phrase is swapped for its "we" version, or "the owner" where the point is that the owner is on site.
 * The owner's name stays where it says who runs the company: About and the blog byline.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Old phrase => new phrase. The longest match wins, and a replaced phrase is never replaced again.
 *
 * @return array
 */
function jimenez_we_phrases() {
	$map = array(
		// The owner is on site.
		'Vicente is on site</span>'                                  => 'On site while we build</span>',
		'and Vicente is on site while we build'                      => 'and the owner is on site while we build',
		'Our crew builds it with Vicente on site.'                   => 'Our crew builds it with the owner on site.',
		'Vicente Jimenez designs your yard and is on site while we build it.' => 'We design your yard, and the owner is on site while we build it.',
		'Owner Vicente Jimenez is on site for every job'             => 'The owner is on site for every job',
		'Vicente Jimenez is on site for every job'                   => 'The owner is on site for every job',
		'Vicente is on site for every job'                           => 'The owner is on site for every job',
		'Vicente Jimenez is on site for every project'               => 'The owner is on site for every project',
		'Vicente is on site for every project'                       => 'The owner is on site for every project',
		'Vicente Jimenez is on every job'                            => 'The owner is on every job',
		'with owner Vicente Jimenez on site'                         => 'with the owner on site',
		"Owner Vicente Jimenez. He's on site for every job."         => 'The owner, who is on site for every job.',
		"Vicente designs knowing what the ground will need, and he's on site while we build." => 'We design knowing what the ground will need, and the owner is on site while we build.',
		"Owner Vicente Jimenez designs and builds patios, planting beds, lawns and outdoor living spaces here, and he's on site for every job." => 'We design and build patios, planting beds, lawns and outdoor living spaces here, and the owner is on site for every job.',
		'Our crew does, with owner Vicente Jimenez on site. He is also the one who walks your yard and gives you the written quote, so you deal' => 'Our crew does, with the owner on site. We walk your yard, give you the written quote and build the patio, so you deal',

		// Calls and messages.
		'Vicente usually calls back'                                 => 'We usually call back',
		'Vicente calls back, usually the same day on weekdays, and sets up' => 'We call back, usually the same day on weekdays, and set up',
		"Call Vicente, or send the form and he'll call you back."    => "Call us, or send the form and we'll call you back.",
		"Send the short form or call Vicente. He'll come out"        => "Send the short form or call us. We'll come out",
		'Tell Vicente about your project. He usually calls back the same day on weekdays and sets up' => 'Tell us about your project. We usually call back the same day on weekdays and set up',
		'How fast will Vicente call back?'                           => 'How fast will you call back?',
		"Tell Vicente what bothers you about the yard. He'll walk it with you and suggest" => "Tell us what bothers you about the yard. We'll walk it with you and suggest",
		'Tell Vicente what you have in mind'                         => 'Tell us what you have in mind',
		'Something missing? Call Vicente.'                           => 'Something missing? Call us.',
		'Ask Vicente'                                                => 'Ask us',
		'Want to meet Vicente?'                                      => 'Want to meet us?',
		'He will walk the property with you and give you'            => 'We will walk the property with you and give you',

		// Visits, plans and prices.
		'Vicente comes out for a free site visit and gives you'      => 'We come out for a free site visit and give you',
		'Vicente comes out and walks the property'                   => 'We come out and walk the property',
		'Vicente comes to the property, walks it with you and hears' => 'We come to the property, walk it with you and hear',
		'Vicente visits the property and gives you'                  => 'We visit the property and give you',
		'Vicente walks the property with you and hears'              => 'We walk the property with you and hear',
		'Vicente walks the yard with you and hears'                  => 'We walk the yard with you and hear',
		'Vicente walks the property with you and draws the plan'     => 'We walk the property with you and draw the plan',
		'Vicente walks the property with you, draws the plan'        => 'We walk the property with you, draw the plan',
		'Vicente walks the property with you, draws up a plan'       => 'We walk the property with you, draw up a plan',
		'Vicente walks the property with you. He draws a plan'       => 'We walk the property with you and draw a plan',
		'Vicente walks the property first'                           => 'We walk the property first',
		'Either way, Vicente walks the property'                     => 'Either way, we walk the property',
		'Vicente walks your yard in'                                 => 'We walk your yard in',
		', NJ, draws a plan for the patio'                           => ', NJ, draw a plan for the patio',
		'Vicente Jimenez draws the plan and our crew'                => 'We draw the plan and our crew',
		'Vicente lays out the whole space'                           => 'We lay out the whole space',
		'Vicente will show you'                                      => "We'll show you",
		'Vicente can show you'                                       => 'We can show you',
		'so Vicente can see the yard'                                => 'so we can see the yard',
		'means Vicente can come out'                                 => 'means we can come out',
		'what Vicente prices on'                                     => 'what we price on',
		'Vicente plans for that'                                     => 'We plan for that',

		// Closing sections from 1.3.2 and 1.3.3.
		'Vicente walks the yard with you, hears how you want to use it, and gives you' => 'We walk the yard with you, hear how you want to use it, and give you',
		'Vicente walks the yard with you, then we draw up'           => 'We walk the yard with you, then draw up',
		'Vicente walks the yard with you, talks through where the lights go, and gives you' => 'We walk the yard with you, talk through where the lights go, and give you',
		'Vicente walks the yard with you and plans'                  => 'We walk the yard with you and plan',
		'Vicente walks the yard with you and gives you'              => 'We walk the yard with you and give you',
		"Tell Vicente if it's a home or a business and what needs clearing. He'll call" => "Tell us if it's a home or a business and what needs clearing. We'll call",
		"Tell Vicente about the house. He'll call"                   => "Tell us about the house. We'll call",

		// Spanish.
		'Vicente Jimenez diseña su jardín y está en la obra'         => 'Diseñamos su jardín y el dueño está en la obra',
		'Vicente ve el terreno y escucha'                            => 'Vemos el terreno y escuchamos',
		'Vicente está en la obra'                                    => 'El dueño está en la obra',
		'Vicente visita la propiedad y le da'                        => 'Visitamos la propiedad y le damos',
		'Vicente Jimenez está en cada obra'                          => 'El dueño está en cada obra',
	);
	foreach ( array( 'slope', 'driveway', 'pool', 'lawn', 'job' ) as $thing ) {
		$map[ "Vicente comes to see the {$thing} and gives you" ] = "We come to see the {$thing} and give you";
	}
	foreach ( $map as $old => $new ) { // Pages use both kinds of apostrophe.
		$map[ str_replace( "'", '’', $old ) ] = false === strpos( $old, "'" ) ? $new : str_replace( "'", '’', $new );
	}
	return $map;
}

/**
 * @param string $text Any saved text.
 * @return string
 */
function jimenez_we_voice( $text ) {
	static $map = null;
	if ( null === $map ) {
		$map = jimenez_we_phrases();
	}
	return strtr( (string) $text, $map );
}

/**
 * Every saved page, post, project and template part, with its search title and description.
 *
 * @return string[] What changed, for the tests.
 */
function jimenez_apply_we_voice() {
	$changed = array();
	$keys    = array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_opengraph-description', '_yoast_wpseo_twitter-description', '_jimenez_seo_title' );
	// Saving a page again would strip its SVG icons, so filters stay off until every save is done.
	kses_remove_filters();
	foreach ( get_posts( array(
		'post_type'        => array( 'page', 'post', 'js_project', 'wp_template', 'wp_template_part', 'wp_block' ),
		'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'numberposts'      => -1,
		'suppress_filters' => true,
	) ) as $post ) {
		$did = false;
		foreach ( $keys as $key ) {
			$old = (string) get_post_meta( $post->ID, $key, true );
			$new = jimenez_we_voice( $old );
			if ( $new !== $old ) {
				update_post_meta( $post->ID, $key, wp_slash( $new ) );
				$did = true;
			}
		}
		$content = jimenez_we_voice( $post->post_content );
		$excerpt = jimenez_we_voice( $post->post_excerpt );
		if ( $content !== $post->post_content || $excerpt !== $post->post_excerpt ) {
			wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $content, 'post_excerpt' => $excerpt ) ) );
			$did = true;
		}
		if ( $did ) {
			$changed[] = $post->post_name . ': says "we"';
		}
	}
	kses_init(); // Back to what this user normally has.
	return $changed;
}
