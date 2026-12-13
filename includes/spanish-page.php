<?php
/**
 * The Spanish page (/es/): created once as a draft for the owner to read and publish.
 * Only facts already on the English site. Once published, the home page and /es/ point to each other with hreflang.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Published Spanish page, or null. */
function jimenez_spanish_page() {
	$page = get_page_by_path( 'es' );
	return ( $page && 'publish' === $page->post_status ) ? $page : null;
}

/**
 * Block content for the Spanish page.
 *
 * @return string
 */
function jimenez_spanish_page_content() {
	$b        = jimenez_business();
	$names    = jimenez_form_text( 'es' )['services'];
	$services = '';
	foreach ( $b['services'] as $slug => $name ) {
		$label     = isset( $names[ $slug ] ) ? $names[ $slug ] : $name;
		$services .= '<li><a href="/services/' . esc_attr( $slug ) . '/">' . esc_html( $label ) . '</a></li>';
	}
	$faq = array(
		array( '¿Cobran por el presupuesto?', 'No. Vicente visita la propiedad y le da un presupuesto por escrito sin costo y sin compromiso.' ),
		array( '¿Puedo hablar en español durante todo el proyecto?', 'Sí. Nuestro equipo trabaja en inglés y en español, desde la primera llamada hasta el último día de la obra.' ),
		array( '¿Están asegurados?', 'Sí, Jimenez Scapez está asegurado.' ),
		array( '¿Por qué no publican precios?', 'Porque cada jardín es diferente. El tamaño, los materiales y el acceso al terreno cambian el precio. Después de la visita gratis usted recibe un número real por escrito.' ),
		array( '¿Dónde trabajan?', 'Tenemos base en Bridgeton, NJ. La mayoría de nuestros trabajos son en el condado de Cumberland, y también trabajamos en los condados de Salem, Gloucester y Burlington.' ),
	);
	$faq_html = '';
	foreach ( $faq as $qa ) {
		$faq_html .= "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>" . esc_html( $qa[0] ) . "</summary><!-- wp:paragraph -->\n<p>" . esc_html( $qa[1] ) . "</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n";
	}

	return '<!-- wp:group {"anchor":"estimate","layout":{"type":"default"}} -->
<div id="estimate" class="wp-block-group"><!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"62%"} -->
<div class="wp-block-column" style="flex-basis:62%"><!-- wp:paragraph {"className":"js-lede"} -->
<p class="js-lede">Diseñamos y construimos patios, jardines, decks e iluminación exterior para casas en el sur de Nueva Jersey. Vicente Jimenez diseña su jardín y está en la obra mientras la construimos. Hablamos español.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"js-form-card js-glass is-light","layout":{"type":"default"}} -->
<div class="wp-block-group js-form-card js-glass is-light"><!-- wp:shortcode -->
[jimenez_estimate_form lang="es"]
<!-- /wp:shortcode --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->

<!-- wp:column {"width":"38%"} -->
<div class="wp-block-column" style="flex-basis:38%"><!-- wp:heading {"className":"is-small"} -->
<h2 class="wp-block-heading is-small">Llame o escriba</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a class="js-call" href="tel:' . esc_attr( $b['phone_e164'] ) . '">' . esc_html( $b['phone'] ) . '</a><br><a href="mailto:' . esc_attr( $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"is-small"} -->
<h2 class="wp-block-heading is-small">Horario</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Lunes a viernes, de 7am a 5pm</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"is-small"} -->
<h2 class="wp-block-heading is-small">Dónde trabajamos</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Con base en Bridgeton, NJ. Trabajamos en los condados de Cumberland, Salem, Gloucester y Burlington.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Lo que hacemos</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Un solo equipo diseña y construye. Usted no tiene que contratar a un diseñador y después buscar a otro contratista que entienda el plano de otra manera.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list">' . $services . '</ul>
<!-- /wp:list -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Cómo trabajamos</h2>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><li><strong>Llame o mande el formulario.</strong> Le devolvemos la llamada el mismo día entre semana.</li><li><strong>Visita gratis.</strong> Vicente ve el terreno y escucha lo que usted quiere.</li><li><strong>Diseño y presupuesto por escrito.</strong> Sin compromiso.</li><li><strong>Construimos.</strong> Vicente está en la obra en cada proyecto.</li></ol>
<!-- /wp:list -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Preguntas frecuentes</h2>
<!-- /wp:heading -->

<!-- wp:group {"className":"js-faq","layout":{"type":"default"}} -->
<div class="wp-block-group js-faq">' . $faq_html . '</div>
<!-- /wp:group -->';
}

/**
 * Create the Spanish page as a draft if there is no page at /es/ yet.
 *
 * @return int|null New page ID.
 */
function jimenez_create_spanish_draft() {
	if ( get_page_by_path( 'es', OBJECT, 'page' ) ) {
		return null;
	}
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'draft',
		'post_name'    => 'es',
		'post_title'   => 'Paisajismo y patios en Bridgeton, NJ',
		'post_excerpt' => 'Diseño de jardines, patios de adoquín y decks en Bridgeton y el sur de Nueva Jersey. Vicente Jimenez está en cada obra. Visita y presupuesto por escrito gratis.',
		'post_content' => jimenez_spanish_page_content(),
	) );
	if ( ! $id || is_wp_error( $id ) ) {
		return null;
	}
	update_post_meta( $id, '_yoast_wpseo_title', 'Paisajismo y Patios en Bridgeton, NJ | Jimenez Scapez' );
	update_post_meta( $id, '_yoast_wpseo_metadesc', 'Diseño de jardines, patios de adoquín y decks en Bridgeton y el sur de Nueva Jersey. Vicente Jimenez está en cada obra. Presupuesto gratis por escrito.' );
	update_post_meta( $id, '_jimenez_seo_title', 'Paisajismo y Patios en Bridgeton, NJ | Jimenez Scapez' );
	return $id;
}

/* <html lang="es-US"> on the Spanish page. */
add_filter( 'language_attributes', function ( $output ) {
	if ( ! is_admin() && is_page( 'es' ) ) {
		$output = preg_replace( '/lang="[^"]*"/', 'lang="es-US"', $output );
	}
	return $output;
} );

/* hreflang between the home page and /es/, only once /es/ is published. */
add_action( 'wp_head', function () {
	$es = jimenez_spanish_page();
	if ( ! $es || ! ( is_front_page() || is_page( $es->ID ) ) ) {
		return;
	}
	$home = home_url( '/' );
	printf( '<link rel="alternate" hreflang="en-US" href="%s">' . "\n", esc_url( $home ) );
	printf( '<link rel="alternate" hreflang="es-US" href="%s">' . "\n", esc_url( get_permalink( $es ) ) );
	printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( $home ) );
}, 3 );
