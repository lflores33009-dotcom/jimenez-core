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
	);
}

add_shortcode( 'jimenez_estimate_form', function ( $atts ) {
	$atts     = shortcode_atts( array( 'service' => '' ), $atts );
	$b        = jimenez_business();
	$status   = isset( $_GET['estimate'] ) ? sanitize_key( wp_unslash( $_GET['estimate'] ) ) : '';
	$problems = isset( $_GET['missing'] ) ? array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_GET['missing'] ) ) ) ) : array();
	$labels   = jimenez_lead_fields();

	ob_start();
	if ( 'sent' === $status ) {
		printf(
			'<div class="js-form-status" role="status"><strong>Thanks, we have your request.</strong> Vicente will call you back, usually the same day on weekdays. Need us sooner? Call <a class="js-call" href="tel:%1$s">%2$s</a>.</div>',
			esc_attr( $b['phone_e164'] ),
			esc_html( $b['phone'] )
		);
	} elseif ( 'error' === $status ) {
		$names = array_filter( array_map( function ( $key ) use ( $labels ) {
			return isset( $labels[ $key ] ) ? strtolower( $labels[ $key ] ) : ( 'photos' === $key ? 'photos (JPG, PNG or WebP, 8 MB each, 3 at most)' : '' );
		}, $problems ) );
		printf(
			'<div class="js-form-status is-error" role="alert"><strong>That didn\'t go through.</strong> %1$s Or call <a class="js-call" href="tel:%2$s">%3$s</a>.</div>',
			$names ? esc_html( 'Please check: ' . implode( ', ', $names ) . '.' ) : 'Please try again.',
			esc_attr( $b['phone_e164'] ),
			esc_html( $b['phone'] )
		);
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
	<form class="js-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="jimenez_estimate">
		<input type="hidden" name="return_to" value="<?php echo esc_url( get_permalink() ); ?>">
		<input type="hidden" name="started" value="<?php echo esc_attr( time() ); ?>">
		<?php wp_nonce_field( 'jimenez_estimate', 'jimenez_nonce', true, true ); ?>
		<div class="js-hp" aria-hidden="true"><label for="<?php echo esc_attr( $id( 'website' ) ); ?>">Leave this empty</label><input id="<?php echo esc_attr( $id( 'website' ) ); ?>" type="text" name="website" tabindex="-1" autocomplete="off"></div>

		<div class="js-field"><label for="<?php echo esc_attr( $id( 'name' ) ); ?>">Your name</label><input id="<?php echo esc_attr( $id( 'name' ) ); ?>" name="name" type="text" autocomplete="name" required maxlength="100"<?php echo $bad( 'name' ); ?>></div>
		<div class="js-field"><label for="<?php echo esc_attr( $id( 'phone' ) ); ?>">Phone</label><input id="<?php echo esc_attr( $id( 'phone' ) ); ?>" name="phone" type="tel" autocomplete="tel" required maxlength="30" inputmode="tel"<?php echo $bad( 'phone' ); ?>></div>
		<div class="js-field"><label for="<?php echo esc_attr( $id( 'service' ) ); ?>">What do you need?</label>
			<select id="<?php echo esc_attr( $id( 'service' ) ); ?>" name="service" required<?php echo $bad( 'service' ); ?>>
				<option value="">Choose a service</option>
				<?php foreach ( $b['services'] as $slug => $name ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $atts['service'], $slug ); ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
				<option value="other">Something else</option>
			</select>
		</div>
		<div class="js-field"><label for="<?php echo esc_attr( $id( 'town' ) ); ?>">Town</label><input id="<?php echo esc_attr( $id( 'town' ) ); ?>" name="town" type="text" autocomplete="address-level2" required maxlength="80"<?php echo $bad( 'town' ); ?>></div>

		<details class="js-more is-wide"<?php echo $open_details; ?>>
			<summary>Add details or photos <span class="js-optional">(optional)</span></summary>
			<div class="js-more-fields">
				<div class="js-field"><label for="<?php echo esc_attr( $id( 'email' ) ); ?>">Email</label><input id="<?php echo esc_attr( $id( 'email' ) ); ?>" name="email" type="email" autocomplete="email" maxlength="120"<?php echo $bad( 'email' ); ?>></div>
				<div class="js-field"><label for="<?php echo esc_attr( $id( 'address' ) ); ?>">Property address</label><input id="<?php echo esc_attr( $id( 'address' ) ); ?>" name="address" type="text" autocomplete="street-address" maxlength="200"></div>
				<div class="js-field is-wide"><label for="<?php echo esc_attr( $id( 'message' ) ); ?>">What do you have in mind?</label><textarea id="<?php echo esc_attr( $id( 'message' ) ); ?>" name="message" maxlength="3000" rows="3"></textarea></div>
				<div class="js-field is-wide"><label for="<?php echo esc_attr( $id( 'photos' ) ); ?>">Photos of the yard <span class="js-optional">(up to 3)</span></label><input id="<?php echo esc_attr( $id( 'photos' ) ); ?>" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple<?php echo $bad( 'photos' ); ?>></div>
			</div>
		</details>

		<button type="submit">Get my free estimate</button>
		<p class="js-form-note"><strong>What happens next:</strong> Vicente calls you back, usually the same day on weekdays, to set up a free site visit. You get a written quote. No obligation. <a href="<?php echo esc_url( home_url( '/privacy/' ) ); ?>">Privacy</a></p>
	</form>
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

	if ( ! isset( $_POST['jimenez_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['jimenez_nonce'] ) ), 'jimenez_estimate' ) ) {
		jimenez_form_return( 'error' );
	}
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
	wp_mail( $b['lead_to'], sprintf( 'New estimate request: %s in %s', $service_name, $lead['town'] ), implode( "\n", $lines ), $headers );

	// Short reply to the customer.
	if ( $lead['email'] ) {
		wp_mail(
			$lead['email'],
			'We got your request - Jimenez Scapez',
			sprintf( "Hi %s,\n\nThanks for reaching out about %s. Vicente will call you at %s, usually the same day on weekdays (Monday to Friday, 7am to 5pm).\n\nIf you'd rather call us: %s\n\nJimenez Scapez\nHablamos español.", $lead['name'], strtolower( $service_name ), $lead['phone'], $b['phone'] )
		);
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
