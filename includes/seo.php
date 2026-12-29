<?php
/**
 * Schema (JSON-LD), meta description, social tags, title override and breadcrumbs.
 * Steps aside for titles and meta if Yoast SEO or Rank Math is active.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * True when a full SEO plugin is handling titles and meta.
 */
function jimenez_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
}

/**
 * Plain-text description for the current page: the excerpt, else the start of the content.
 */
function jimenez_page_description( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return get_bloginfo( 'description' );
	}
	$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) );
	$text = trim( preg_replace( '/\s+/', ' ', $text ) );
	if ( mb_strlen( $text ) > 155 ) {
		$text = rtrim( mb_substr( $text, 0, 152 ), " ,.;:" ) . '...';
	}
	return $text;
}

/* Title override from the "_jimenez_seo_title" field. */
register_post_meta( 'page', '_jimenez_seo_title', array(
	'type'          => 'string',
	'single'        => true,
	'show_in_rest'  => true,
	'auth_callback' => function () {
		return current_user_can( 'edit_pages' );
	},
) );

add_filter( 'pre_get_document_title', function ( $title ) {
	if ( jimenez_seo_plugin_active() || ! is_singular() ) {
		return $title;
	}
	$custom = get_post_meta( get_queried_object_id(), '_jimenez_seo_title', true );
	return $custom ? $custom : $title;
} );

add_filter( 'document_title_separator', function () {
	return '|';
} );

/* Meta description and social tags. */
add_action( 'wp_head', function () {
	if ( jimenez_seo_plugin_active() ) {
		return;
	}
	$desc  = is_singular() ? jimenez_page_description() : get_bloginfo( 'description' );
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	$logo  = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );

	if ( $desc ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	}
	printf( '<meta property="og:type" content="%s">' . "\n", is_front_page() ? 'website' : 'article' );
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( jimenez_business()['name'] ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	if ( $desc ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
	}
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
	if ( $logo ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $logo ) );
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}, 2 );

/**
 * Breadcrumb trail for the current page: Home, then ancestors, then the page.
 *
 * @return array List of [name, url].
 */
function jimenez_breadcrumb_trail() {
	$trail = array( array( 'Home', home_url( '/' ) ) );
	if ( is_singular() && ! is_front_page() ) {
		$post = get_queried_object();
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
			$trail[] = array( get_the_title( $ancestor ), get_permalink( $ancestor ) );
		}
		$trail[] = array( get_the_title( $post ), get_permalink( $post ) );
	}
	return apply_filters( 'jimenez_breadcrumb_trail', $trail );
}

add_shortcode( 'jimenez_breadcrumbs', function () {
	if ( is_front_page() ) {
		return '';
	}
	$trail = jimenez_breadcrumb_trail();
	$last  = count( $trail ) - 1;
	$out   = '<nav class="js-crumbs" aria-label="Breadcrumb"><ol>';
	foreach ( $trail as $i => $crumb ) {
		$out .= $i === $last
			? '<li aria-current="page">' . esc_html( $crumb[0] ) . '</li>'
			: '<li><a href="' . esc_url( $crumb[1] ) . '">' . esc_html( $crumb[0] ) . '</a></li>';
	}
	return $out . '</ol></nav>';
} );

/**
 * FAQ pairs from Details blocks placed inside a group with the class "js-faq".
 */
function jimenez_collect_faqs( $blocks, $inside = false ) {
	$faqs = array();
	foreach ( $blocks as $block ) {
		$class    = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
		$in_faq   = $inside || false !== strpos( $class, 'js-faq' );
		if ( $in_faq && 'core/details' === $block['blockName'] ) {
			$question = isset( $block['attrs']['summary'] ) ? wp_strip_all_tags( $block['attrs']['summary'] ) : '';
			if ( ! $question && preg_match( '#<summary>(.*?)</summary>#s', $block['innerHTML'], $m ) ) {
				$question = wp_strip_all_tags( $m[1] );
			}
			$answer = trim( wp_strip_all_tags( render_block( array_merge( $block, array( 'attrs' => array() ) ) ) ) );
			$answer = trim( preg_replace( '/^' . preg_quote( $question, '/' ) . '/', '', $answer ) );
			if ( $question && $answer ) {
				$faqs[] = array( $question, preg_replace( '/\s+/', ' ', $answer ) );
			}
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$faqs = array_merge( $faqs, jimenez_collect_faqs( $block['innerBlocks'], $in_faq ) );
		}
	}
	return $faqs;
}

/* JSON-LD graph. */
add_action( 'wp_head', function () {
	$b        = jimenez_business();
	$home     = home_url( '/' );
	$biz_id   = $home . '#business';
	$logo     = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
	$areas    = array_map( function ( $county ) use ( $b ) {
		return array( '@type' => 'AdministrativeArea', 'name' => $county . ', ' . $b['region'] );
	}, $b['counties'] );
	foreach ( $b['towns'] as $town ) {
		$areas[] = array( '@type' => 'City', 'name' => $town . ', ' . $b['region'] );
	}

	$business = array(
		'@type'                     => 'HomeAndConstructionBusiness',
		'@id'                       => $biz_id,
		'name'                      => $b['name'],
		'url'                       => $home,
		'telephone'                 => $b['phone_e164'],
		'email'                     => $b['email'],
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'addressLocality' => $b['locality'],
			'addressRegion'   => $b['region'],
			'addressCountry'  => $b['country'],
		),
		'areaServed'                => $areas,
		'knowsLanguage'             => $b['languages'],
		'founder'                   => array( '@type' => 'Person', 'name' => $b['owner'] ),
		'openingHoursSpecification' => array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => $b['hours']['days'],
			'opens'     => $b['hours']['opens'],
			'closes'    => $b['hours']['closes'],
		),
		'makesOffer'                => array_values( array_map( function ( $name ) use ( $biz_id ) {
			return array( '@type' => 'Offer', 'itemOffered' => array( '@type' => 'Service', 'name' => $name ) );
		}, $b['services'] ) ),
	);
	$same_as = array_values( array_filter( array_merge( array( $b['profile_url'] ), (array) $b['same_as'] ) ) );
	if ( $same_as ) {
		$business['sameAs'] = $same_as;
	}
	if ( $b['profile_url'] ) {
		$business['hasMap'] = $b['profile_url'];
	}
	if ( $logo ) {
		$business['logo']  = $logo;
		$business['image'] = $logo;
	}

	$graph = array( $business );

	if ( is_front_page() && ! defined( 'WPSEO_VERSION' ) ) { // Yoast prints the WebSite node itself (see below).
		$graph[] = array(
			'@type'     => 'WebSite',
			'@id'       => $home . '#website',
			'url'       => $home,
			'name'      => $b['name'],
			'publisher' => array( '@id' => $biz_id ),
			'inLanguage'=> 'en-US',
		);
	}

	if ( is_singular() ) {
		$post = get_queried_object();

		if ( ! is_front_page() && ! defined( 'WPSEO_VERSION' ) ) { // Yoast prints the same breadcrumb itself.
			$items = array();
			foreach ( jimenez_breadcrumb_trail() as $i => $crumb ) {
				$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $crumb[0], 'item' => $crumb[1] );
			}
			$graph[] = array( '@type' => 'BreadcrumbList', '@id' => get_permalink( $post ) . '#breadcrumb', 'itemListElement' => $items );
		}

		$parent = $post->post_parent ? get_post( $post->post_parent ) : null;
		if ( 'page' === $post->post_type && $parent && 'services' === $parent->post_name ) {
			$graph[] = array(
				'@type'       => 'Service',
				'@id'         => get_permalink( $post ) . '#service',
				'name'        => isset( $b['services'][ $post->post_name ] ) ? $b['services'][ $post->post_name ] : get_the_title( $post ),
				'serviceType' => isset( $b['services'][ $post->post_name ] ) ? $b['services'][ $post->post_name ] : get_the_title( $post ),
				'description' => jimenez_page_description( $post ),
				'provider'    => array( '@id' => $biz_id ),
				'areaServed'  => $areas,
				'url'         => get_permalink( $post ),
			);
		}

		$local_service = get_post_meta( $post->ID, '_jimenez_service', true );
		$local_area    = get_post_meta( $post->ID, '_jimenez_area', true );
		if ( $local_service && $local_area ) {
			$graph[] = array(
				'@type'       => 'Service',
				'@id'         => get_permalink( $post ) . '#service',
				'name'        => $local_service . ' in ' . $local_area . ', ' . $b['region'],
				'serviceType' => $local_service,
				'description' => jimenez_page_description( $post ),
				'provider'    => array( '@id' => $biz_id ),
				'areaServed'  => array( '@type' => 'Place', 'name' => $local_area . ', ' . $b['region'] ),
				'url'         => get_permalink( $post ),
			);
		}

		// Town and county pages (area-pages.php): what we do, and where.
		$hub_area = get_post_meta( $post->ID, '_jimenez_hub_area', true );
		if ( $hub_area && ! $local_service ) {
			$hub_in = (string) get_post_meta( $post->ID, '_jimenez_hub_in', true );
			$place  = array( '@type' => 'Place', 'name' => $hub_area . ', ' . $b['region'] );
			if ( $hub_in && 'New Jersey' !== $hub_in ) {
				$place['containedInPlace'] = array( '@type' => 'AdministrativeArea', 'name' => $hub_in . ', ' . $b['region'] );
			} else {
				$place['@type']            = 'AdministrativeArea';
				$place['containedInPlace'] = array( '@type' => 'State', 'name' => 'New Jersey' );
			}
			$graph[] = array(
				'@type'       => 'Service',
				'@id'         => get_permalink( $post ) . '#service',
				'name'        => 'Landscaping and hardscaping in ' . $hub_area . ', ' . $b['region'],
				'serviceType' => 'Landscaping and hardscaping',
				'description' => jimenez_page_description( $post ),
				'provider'    => array( '@id' => $biz_id ),
				'areaServed'  => $place,
				'url'         => get_permalink( $post ),
			);
		}

		$faqs = jimenez_collect_faqs( parse_blocks( $post->post_content ) );
		if ( $faqs ) {
			$graph[] = array(
				'@type'      => 'FAQPage',
				'@id'        => get_permalink( $post ) . '#faq',
				'mainEntity' => array_map( function ( $faq ) {
					return array( '@type' => 'Question', 'name' => $faq[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $faq[1] ) );
				}, $faqs ),
			);
		}
	}

	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 5 );

/*
 * Yoast prints its own WebSite and Organization nodes. Make them say the business name (not the
 * WordPress site title, which was "jimenezscapez"), point the website at the business, and carry
 * the same profile links, so Google sees one business with one name.
 */
add_filter( 'wpseo_schema_website', function ( $data ) {
	$b                     = jimenez_business();
	$data['name']          = $b['name'];
	$data['alternateName'] = array( 'Jimenez Scapez Landscaping', wp_parse_url( home_url(), PHP_URL_HOST ) );
	$data['inLanguage']    = 'en-US';
	return $data;
} );
add_filter( 'wpseo_schema_organization', function ( $data ) {
	$b            = jimenez_business();
	$data['name'] = $b['name'];
	$same_as      = array_values( array_filter( array_merge( array( $b['profile_url'] ), (array) $b['same_as'] ) ) );
	if ( $same_as ) {
		$data['sameAs'] = array_values( array_unique( array_merge( isset( $data['sameAs'] ) ? (array) $data['sameAs'] : array(), $same_as ) ) );
	}
	return $data;
} );
add_filter( 'wpseo_schema_company_name', function () {
	return jimenez_business()['name'];
} );
add_filter( 'wpseo_opengraph_site_name', function () {
	return jimenez_business()['name'];
} );

/* The shorter titles from repairs.php, even where Yoast keeps the old one somewhere else (a template, the blog page). */
add_filter( 'wpseo_title', function ( $title ) {
	if ( function_exists( 'jimenez_short_titles' ) ) {
		foreach ( jimenez_short_titles() as $titles ) {
			if ( $title === $titles[0] ) {
				return $titles[1];
			}
		}
	}
	return $title;
} );

/* Category archives: "Snow removal: answers for South Jersey | Jimenez Scapez" instead of "Snow removal Archives - jimenezscapez". */
add_filter( 'wpseo_title', function ( $title ) {
	if ( is_category() && ( false !== stripos( $title, 'Archives' ) || false !== strpos( $title, 'jimenezscapez' ) ) ) {
		$title = single_cat_title( '', false ) . ': answers for South Jersey | ' . jimenez_business()['name'];
	}
	return $title;
} );
