<?php
/**
 * Free-estimate form: [jimenez_estimate_form service="snow-removal"].
 * Saves every lead under Leads in the dashboard, emails Vicente, and sends the customer a short reply.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const JIMENEZ_MAX_PHOTOS     = 3;
const JIMENEZ_MAX_PHOTO_SIZE = 8388608; // 8 MB.

/* Leads, kept private in the dashboard as a backup to email. */
add_action( 'init', function () {
	register_post_type( 'js_lead', array(
		'labels'          => array(
			'name'          => 'Leads',
			'singular_name' => 'Lead',
			'menu_name'     => 'Leads',
			'all_items'     => 'All leads',
			'edit_item'     => 'Lead',
			'search_items'  => 'Search leads',
			'not_found'     => 'No leads yet',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_icon'       => 'dashicons-email-alt',
		'menu_position'   => 3,
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
} );

/**
 * The fields the form collects, in order.
 */
function jimenez_lead_fields() {
	return array(
		'name'      => 'Name',
		'phone'     => 'Phone',
		'email'     => 'Email',
		'town'      => 'Town',
		'service'   => 'Service',
		'address'   => 'Property address',
		'message'   => 'What they have in mind',
		'lang'      => 'Language',
		'page'      => 'Sent from page',
		'source'    => 'First visit came from',
	);
}

/**
 * Form wording in English or Spanish.
 *
 * @param string $lang "en" or "es".
 * @return array
 */
function jimenez_form_text( $lang ) {
	if ( 'es' === $lang ) {
		return array(
			'name'      => 'Su nombre',
			'phone'     => 'Teléfono',
			'need'      => '¿Qué necesita?',
			'choose'    => 'Elija un servicio',
			'other'     => 'Otra cosa',
			'town'      => 'Pueblo o ciudad',
			'more'      => 'Envíe una foto de su jardín o agregue detalles',
			'optional'  => '(opcional)',
			'email'     => 'Correo electrónico',
			'address'   => 'Dirección de la propiedad',
			'message'   => '¿Qué tiene en mente?',
			'photos'    => 'Fotos del jardín',
			'up_to'     => '(hasta 3)',
			'button'    => 'Pedir mi presupuesto gratis',
			'next'      => '<strong>Qué sigue:</strong> Le llamamos, normalmente el mismo día entre semana, para programar una visita gratis. Usted recibe un presupuesto por escrito. Sin compromiso.',
			'privacy'   => 'Privacidad',
			'sent'      => '<strong>Gracias, recibimos su solicitud.</strong><br>Le llamaremos, normalmente el mismo día entre semana. ¿Lo necesita antes? Llame al',
			'failed'    => '<strong>No se pudo enviar.</strong><br>',
			'check'     => 'Por favor revise:',
			'retry'     => 'Por favor intente de nuevo.',
			'or_call'   => 'O llame al',
			'review_by' => 'reseña en Google',
			'reviews'   => 'Ver reseñas en Google',
			'services'  => array(
				'landscape-design'         => 'Diseño de paisajismo',
				'landscaping'              => 'Jardinería y cuidado del césped',
				'hardscaping'              => 'Patios de adoquín y muros',
				'pool-decking'             => 'Pisos alrededor de la piscina',
				'outdoor-living'           => 'Cocinas y espacios exteriores',
				'decks'                    => 'Decks',
				'landscape-lighting'       => 'Iluminación exterior',
				'water-and-fire-features'  => 'Fuentes, fogatas y chimeneas',
				'sod-aeration-overseeding' => 'Césped nuevo, aireación y resiembra',
				'sprinkler-installation'   => 'Sistemas de riego',
				'snow-removal'             => 'Remoción de nieve',
				'christmas-lights'         => 'Luces de Navidad',
				'retaining-walls'          => 'Muros de contención',
				'paver-driveways'          => 'Entradas de adoquín',
			),
			'fields'    => array( 'name' => 'nombre', 'phone' => 'teléfono', 'email' => 'correo electrónico', 'town' => 'pueblo o ciudad', 'service' => 'servicio', 'photos' => 'fotos (JPG, PNG o WebP, 8 MB cada una, máximo 3)' ),
		);
	}
	return array(
		'name'      => 'Your name',
		'phone'     => 'Phone',
		'need'      => 'What do you need?',
		'choose'    => 'Choose a service',
		'other'     => 'Something else',
		'town'      => 'Town',
		'more'      => 'Send a photo of your yard or add details',
		'optional'  => '(optional)',
		'email'     => 'Email',
		'address'   => 'Property address',
		'message'   => 'What do you have in mind?',
		'photos'    => 'Photos of the yard',
		'up_to'     => '(up to 3)',
		'button'    => 'Get my free estimate',
		'next'      => '<strong>What happens next:</strong> We call you back, usually the same day on weekdays, to set up a free site visit. You get a written quote. No obligation.',
		'privacy'   => 'Privacy',
		'sent'      => '<strong>Thanks, we have your request.</strong><br>We will call you back, usually the same day on weekdays. Need us sooner? Call',
		'failed'    => '<strong>That didn\'t go through.</strong><br>',
		'check'     => 'Please check:',
		'retry'     => 'Please try again.',
		'or_call'   => 'Or call',
		'review_by' => 'Google review',
		'reviews'   => 'Read our Google reviews',
		'services'  => array(),
		'fields'    => array( 'name' => 'name', 'phone' => 'phone', 'email' => 'email', 'town' => 'town', 'service' => 'service', 'photos' => 'photos (JPG, PNG or WebP, 8 MB each, 3 at most)' ),
	);
}

/**
 * Real reviews and the HIC number, shown under the form. Nothing prints until they are filled in.
 *
 * @param array  $t    Form wording.
 * @param string $lang "en" or "es".
 * @return string
 */
function jimenez_form_proof( $t, $lang ) {
	$b   = jimenez_business();
	$out = '';
	if ( ! empty( $b['reviews'] ) ) {
		$review = $b['reviews'][0];
		if ( ! empty( $review['text'] ) && ! empty( $review['name'] ) ) {
			$who  = $review['name'] . ( empty( $review['town'] ) ? '' : ', ' . $review['town'] );
			$out .= '<figure class="js-review"><blockquote><p>' . esc_html( $review['text'] ) . '</p></blockquote><figcaption>' . esc_html( $who ) . ' &middot; ' . esc_html( $t['review_by'] );
			if ( ! empty( $b['profile_url'] ) ) {
				$out .= ' &middot; <a href="' . esc_url( $b['profile_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $t['reviews'] ) . '</a>';
			}
			$out .= '</figcaption></figure>';
		}
	}
	if ( ! empty( $b['hic'] ) ) {
		$out .= '<p class="js-credentials">' . esc_html( ( 'es' === $lang ? 'Asegurados · NJ HIC #' : 'Insured · NJ HIC #' ) . $b['hic'] ) . '</p>';
	}
	return $out;
}

add_shortcode( 'jimenez_estimate_form', function ( $atts ) {
	$atts     = shortcode_atts( array( 'service' => '', 'lang' => 'en' ), $atts );
	$lang     = 'es' === $atts['lang'] ? 'es' : 'en';
	$t        = jimenez_form_text( $lang );
	$b        = jimenez_business();
	$status   = isset( $_GET['estimate'] ) ? sanitize_key( wp_unslash( $_GET['estimate'] ) ) : '';
	$problems = isset( $_GET['missing'] ) ? array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_GET['missing'] ) ) ) ) : array();
	$call     = sprintf( '<a class="js-call" href="tel:%1$s" style="white-space:nowrap">%2$s</a>', esc_attr( $b['phone_e164'] ), esc_html( $b['phone'] ) );

	// The theme lays this box out as columns, so the whole message sits in one <span>.
	ob_start();
	if ( 'sent' === $status ) {
		echo '<div class="js-form-status" role="status"><span>' . wp_kses_post( $t['sent'] ) . ' ' . $call . '.</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $call is escaped above.
	} elseif ( 'error' === $status ) {
		$names = array_filter( array_map( function ( $key ) use ( $t ) {
			return isset( $t['fields'][ $key ] ) ? $t['fields'][ $key ] : '';
		}, $problems ) );
		$hint  = $names ? $t['check'] . ' ' . implode( ', ', $names ) . '.' : $t['retry'];
		echo '<div class="js-form-status is-error" role="alert"><span>' . wp_kses_post( $t['failed'] ) . ' ' . esc_html( $hint ) . ' ' . esc_html( $t['or_call'] ) . ' ' . $call . '.</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	static $instance = 0;
	$instance++;
	$id  = function ( $name ) use ( $instance ) {
		return 'js-' . $name . ( $instance > 1 ? '-' . $instance : '' );
	};
	$bad = function ( $key ) use ( $problems ) {
		return in_array( $key, $problems, true ) ? ' aria-invalid="true"' : '';
	};
	$open_details = array_intersect( $problems, array( 'email', 'photos' ) ) ? ' open' : '';
	?>
	<form class="js-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data"<?php echo 'es' === $lang ? ' lang="es"' : ''; ?>>
		<input type="hidden" name="action" value="jimenez_estimate">
		<input type="hidden" name="return_to" value="<?php echo esc_url( get_permalink() ); ?>">
		<input type="hidden" name="started" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
		<input type="hidden" name="source" value="">
		<div class="js-hp" aria-hidden="true"><label for="<?php echo esc_attr( $id( 'website' ) ); ?>">Leave this empty</label><input id="<?php echo esc_attr( $id( 'website' ) ); ?>" type="text" name="website" tabindex="-1" autocomplete="off"></div>

		<div class="js-field"><label for="<?php echo esc_attr( $id( 'name' ) ); ?>"><?php echo esc_html( $t['name'] ); ?></label><input id="<?php echo esc_attr( $id( 'name' ) ); ?>" name="name" type="text" autocomplete="name" required maxlength="100"<?php echo $bad( 'name' ); ?>></div>
		<div class="js-field"><label for="<?php echo esc_attr( $id( 'phone' ) ); ?>"><?php echo esc_html( $t['phone'] ); ?></label><input id="<?php echo esc_attr( $id( 'phone' ) ); ?>" name="phone" type="tel" autocomplete="tel" required maxlength="30" inputmode="tel"<?php echo $bad( 'phone' ); ?>></div>
		<div class="js-field"><label for="<?php echo esc_attr( $id( 'service' ) ); ?>"><?php echo esc_html( $t['need'] ); ?></label>
			<select id="<?php echo esc_attr( $id( 'service' ) ); ?>" name="service" required<?php echo $bad( 'service' ); ?>>
				<option value=""><?php echo esc_html( $t['choose'] ); ?></option>
				<?php foreach ( $b['services'] as $slug => $name ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $atts['service'], $slug ); ?>><?php echo esc_html( isset( $t['services'][ $slug ] ) ? $t['services'][ $slug ] : $name ); ?></option>
				<?php endforeach; ?>
				<option value="other"><?php echo esc_html( $t['other'] ); ?></option>
			</select>
		</div>
		<div class="js-field"><label for="<?php echo esc_attr( $id( 'town' ) ); ?>"><?php echo esc_html( $t['town'] ); ?></label><input id="<?php echo esc_attr( $id( 'town' ) ); ?>" name="town" type="text" autocomplete="address-level2" required maxlength="80"<?php echo $bad( 'town' ); ?>></div>

		<details class="js-more is-wide"<?php echo $open_details; ?>>
			<summary><span><?php echo esc_html( $t['more'] ); ?> <span class="js-optional"><?php echo esc_html( $t['optional'] ); ?></span></span></summary>
			<div class="js-more-fields">
				<div class="js-field"><label for="<?php echo esc_attr( $id( 'email' ) ); ?>"><?php echo esc_html( $t['email'] ); ?></label><input id="<?php echo esc_attr( $id( 'email' ) ); ?>" name="email" type="email" autocomplete="email" maxlength="120"<?php echo $bad( 'email' ); ?>></div>
				<div class="js-field"><label for="<?php echo esc_attr( $id( 'address' ) ); ?>"><?php echo esc_html( $t['address'] ); ?></label><input id="<?php echo esc_attr( $id( 'address' ) ); ?>" name="address" type="text" autocomplete="street-address" maxlength="200"></div>
				<div class="js-field is-wide"><label for="<?php echo esc_attr( $id( 'message' ) ); ?>"><?php echo esc_html( $t['message'] ); ?></label><textarea id="<?php echo esc_attr( $id( 'message' ) ); ?>" name="message" maxlength="3000" rows="3"></textarea></div>
				<div class="js-field is-wide"><label for="<?php echo esc_attr( $id( 'photos' ) ); ?>"><?php echo esc_html( $t['photos'] ); ?> <span class="js-optional"><?php echo esc_html( $t['up_to'] ); ?></span></label><input id="<?php echo esc_attr( $id( 'photos' ) ); ?>" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple<?php echo $bad( 'photos' ); ?>></div>
			</div>
		</details>

		<button type="submit"><?php echo esc_html( $t['button'] ); ?></button>
		<p class="js-form-note"><?php echo wp_kses_post( $t['next'] ); ?> <a href="<?php echo esc_url( home_url( '/privacy/' ) ); ?>"><?php echo esc_html( $t['privacy'] ); ?></a></p>
		<?php echo jimenez_form_proof( $t, $lang ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>
	</form>
	<?php if ( 1 === $instance ) : ?>
	<script>
	/* If a send fails, put the visitor's answers back. Kept in this browser tab only, and cleared once a request goes through. */
	( function () {
		var key = 'js_estimate_draft', form = document.querySelector( '.js-form' ), state = ( /[?&]estimate=(sent|error)/.exec( location.search ) || [] )[ 1 ];
		var names = [ 'name', 'phone', 'service', 'town', 'email', 'address', 'message' ];
		try {
			if ( 'sent' === state ) { sessionStorage.removeItem( key ); }
			if ( 'error' === state ) {
				var saved = JSON.parse( sessionStorage.getItem( key ) || '{}' );
				names.forEach( function ( n ) { if ( saved[ n ] && form.elements[ n ] ) { form.elements[ n ].value = saved[ n ]; } } );
				if ( saved.email || saved.address || saved.message ) { form.querySelector( 'details' ).open = true; }
			}
			form.addEventListener( 'submit', function () {
				var now = {};
				names.forEach( function ( n ) { if ( form.elements[ n ] ) { now[ n ] = form.elements[ n ].value; } } );
				sessionStorage.setItem( key, JSON.stringify( now ) );
			} );
		} catch ( e ) { /* storage blocked: the form still works */ }
	}() );
	</script>
	<?php endif; ?>
	<?php
	return ob_get_clean();
} );

/**
 * Send the visitor back to the form with a status.
 */
function jimenez_form_return( $status, $missing = array() ) {
	$back = isset( $_POST['return_to'] ) ? esc_url_raw( wp_unslash( $_POST['return_to'] ) ) : home_url( '/contact/' );
	$back = wp_validate_redirect( $back, home_url( '/contact/' ) );
	$args = array( 'estimate' => $status );
	if ( $missing ) {
		$args['missing'] = implode( ',', $missing );
	}
	wp_safe_redirect( add_query_arg( $args, $back ) . '#estimate' );
	exit;
}

add_action( 'admin_post_nopriv_jimenez_estimate', 'jimenez_handle_estimate' );
add_action( 'admin_post_jimenez_estimate', 'jimenez_handle_estimate' );

function jimenez_handle_estimate() {
	$b = jimenez_business();

	// No expiring security code here on purpose. Saved copies of a page can be more than a day old, and an expired
	// code turned real customers away. The form only creates a private lead, so the checks below are enough.
	// Bots fill the hidden field or submit within seconds: pretend it worked, save nothing.
	$started = isset( $_POST['started'] ) ? (int) $_POST['started'] : 0;
	if ( ! empty( $_POST['website'] ) || ( time() - $started ) < 3 ) {
		jimenez_form_return( 'sent' );
	}

	$lead = array(
		'name'      => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
		'phone'     => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
		'email'     => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
		'town'      => isset( $_POST['town'] ) ? sanitize_text_field( wp_unslash( $_POST['town'] ) ) : '',
		'service'   => isset( $_POST['service'] ) ? sanitize_key( wp_unslash( $_POST['service'] ) ) : '',
		'address'   => isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '',
		'best_time' => isset( $_POST['best_time'] ) ? sanitize_key( wp_unslash( $_POST['best_time'] ) ) : '',
		'message'   => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
		'lang'      => ( isset( $_POST['lang'] ) && 'es' === $_POST['lang'] ) ? 'Spanish' : '',
		'page'      => isset( $_POST['return_to'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_POST['return_to'] ) ), PHP_URL_PATH ) : '',
		'source'    => isset( $_POST['source'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['source'] ) ), 0, 120 ) : '',
	);

	$missing = array();
	foreach ( array( 'name', 'phone', 'town', 'service' ) as $key ) {
		if ( '' === $lead[ $key ] ) {
			$missing[] = $key;
		}
	}
	if ( $lead['phone'] && strlen( preg_replace( '/\D/', '', $lead['phone'] ) ) < 10 ) {
		$missing[] = 'phone';
	}
	if ( ! empty( $_POST['email'] ) && ! is_email( $lead['email'] ) ) {
		$missing[] = 'email';
	}
	if ( $lead['service'] && 'other' !== $lead['service'] && ! isset( $b['services'][ $lead['service'] ] ) ) {
		$missing[] = 'service';
	}

	// Check photos before saving anything.
	$photos = array();
	if ( ! empty( $_FILES['photos']['name'][0] ) ) {
		$count = count( $_FILES['photos']['name'] );
		$types = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
		if ( $count > JIMENEZ_MAX_PHOTOS ) {
			$missing[] = 'photos';
		} else {
			for ( $i = 0; $i < $count; $i++ ) {
				if ( UPLOAD_ERR_NO_FILE === $_FILES['photos']['error'][ $i ] ) {
					continue;
				}
				$check = wp_check_filetype_and_ext( $_FILES['photos']['tmp_name'][ $i ], $_FILES['photos']['name'][ $i ], $types );
				if ( UPLOAD_ERR_OK !== $_FILES['photos']['error'][ $i ] || $_FILES['photos']['size'][ $i ] > JIMENEZ_MAX_PHOTO_SIZE || empty( $check['type'] ) ) {
					$missing[] = 'photos';
					break;
				}
				$photos[] = $i;
			}
		}
	}

	if ( $missing ) {
		jimenez_form_return( 'error', array_unique( $missing ) );
	}

	$service_name = 'other' === $lead['service'] ? 'Something else' : $b['services'][ $lead['service'] ];
	$lead_id      = wp_insert_post( array(
		'post_type'   => 'js_lead',
		'post_status' => 'private',
		'post_title'  => sprintf( '%s, %s, %s', $lead['name'], $service_name, $lead['town'] ),
	) );
	if ( is_wp_error( $lead_id ) || ! $lead_id ) {
		jimenez_form_return( 'error' );
	}
	foreach ( $lead as $key => $value ) {
		update_post_meta( $lead_id, '_lead_' . $key, 'service' === $key ? $service_name : $value );
	}

	// Store photos privately with the lead.
	$photo_links = array();
	if ( $photos ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$files = $_FILES['photos'];
		foreach ( $photos as $i ) {
			$_FILES['js_photo'] = array(
				'name'     => $files['name'][ $i ],
				'type'     => $files['type'][ $i ],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => $files['error'][ $i ],
				'size'     => $files['size'][ $i ],
			);
			$attachment = media_handle_upload( 'js_photo', $lead_id, array( 'post_status' => 'private' ), array(
				'test_form' => false,
				'mimes'     => array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ),
			) );
			if ( ! is_wp_error( $attachment ) ) {
				$photo_links[] = wp_get_attachment_url( $attachment );
			}
		}
	}

	// Email Vicente.
	$lines = array();
	foreach ( jimenez_lead_fields() as $key => $label ) {
		$value = 'service' === $key ? $service_name : $lead[ $key ];
		if ( '' !== $value ) {
			$lines[] = $label . ': ' . $value;
		}
	}
	if ( $photo_links ) {
		$lines[] = 'Photos: ' . implode( ' ', $photo_links );
	}
	$lines[] = '';
	$lines[] = 'Saved in the dashboard under Leads: ' . admin_url( 'post.php?post=' . $lead_id . '&action=edit' );
	$headers = array();
	if ( $lead['email'] ) {
		$headers[] = 'Reply-To: ' . $lead['name'] . ' <' . $lead['email'] . '>';
	}
	$subject = sprintf( 'New estimate request: %s in %s', $service_name, $lead['town'] ) . ( $lead['lang'] ? ' (en español)' : '' );
	wp_mail( $b['lead_to'], $subject, implode( "\n", $lines ), $headers );

	// Short reply to the customer, in the language of the form they used.
	if ( $lead['email'] ) {
		if ( $lead['lang'] ) {
			$es_name = jimenez_form_text( 'es' )['services'];
			$what    = isset( $es_name[ $lead['service'] ] ) ? strtolower( $es_name[ $lead['service'] ] ) : 'su proyecto';
			wp_mail(
				$lead['email'],
				'Recibimos su solicitud - Jimenez Scapez',
				sprintf( "Hola %s:\n\nGracias por escribirnos sobre %s. Le llamaremos al %s, normalmente el mismo día entre semana (lunes a viernes, de 7am a 5pm).\n\nSi prefiere llamarnos: %s\n\nJimenez Scapez", $lead['name'], $what, $lead['phone'], $b['phone'] )
			);
		} else {
			wp_mail(
				$lead['email'],
				'We got your request - Jimenez Scapez',
				sprintf( "Hi %s,\n\nThanks for reaching out about %s. We will call you at %s, usually the same day on weekdays (Monday to Friday, 7am to 5pm).\n\nIf you'd rather call us: %s\n\nJimenez Scapez\nHablamos español.", $lead['name'], strtolower( $service_name ), $lead['phone'], $b['phone'] )
			);
		}
	}

	jimenez_form_return( 'sent' );
}

/* Lead details on the lead screen. */
add_action( 'add_meta_boxes_js_lead', function () {
	add_meta_box( 'jimenez-lead', 'Request details', function ( $post ) {
		echo '<table class="widefat striped"><tbody>';
		foreach ( jimenez_lead_fields() as $key => $label ) {
			$value = get_post_meta( $post->ID, '_lead_' . $key, true );
			if ( 'phone' === $key && $value ) {
				$value = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $value ) ) . '">' . esc_html( $value ) . '</a>';
			} elseif ( 'email' === $key && $value ) {
				$value = '<a href="mailto:' . esc_attr( $value ) . '">' . esc_html( $value ) . '</a>';
			} else {
				$value = nl2br( esc_html( $value ) );
			}
			printf( '<tr><th style="width:180px">%s</th><td>%s</td></tr>', esc_html( $label ), $value ? $value : '&mdash;' );
		}
		$photos = get_attached_media( 'image', $post->ID );
		if ( $photos ) {
			echo '<tr><th>Photos</th><td>';
			foreach ( $photos as $photo ) {
				echo '<a href="' . esc_url( wp_get_attachment_url( $photo->ID ) ) . '" target="_blank" rel="noopener">' . wp_get_attachment_image( $photo->ID, 'thumbnail' ) . '</a> ';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}, 'js_lead', 'normal', 'high' );
} );

add_filter( 'manage_js_lead_posts_columns', function ( $cols ) {
	return array( 'cb' => $cols['cb'], 'title' => 'Lead', 'phone' => 'Phone', 'service' => 'Service', 'town' => 'Town', 'date' => 'Received' );
} );

add_action( 'manage_js_lead_posts_custom_column', function ( $col, $post_id ) {
	if ( in_array( $col, array( 'phone', 'service', 'town' ), true ) ) {
		echo esc_html( get_post_meta( $post_id, '_lead_' . $col, true ) );
	}
}, 10, 2 );

/* Lead photos stay out of the public media library and search results. */
add_filter( 'ajax_query_attachments_args', function ( $query ) {
	$query['post_status'] = 'inherit';
	return $query;
} );
