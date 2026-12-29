<?php
/**
 * The one source of business facts. Change them here and the schema, form and emails follow.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Business facts confirmed by the owner.
 *
 * @return array
 */
function jimenez_business() {
	$defaults = array(
		'name'      => 'Jimenez Scapez',
		'owner'     => 'Vicente Jimenez',
		'phone'     => '856-575-8063',
		'phone_e164'=> '+18565758063',
		'email'     => 'jimenzlandscape21@gmail.com',
		'profile_url' => 'https://share.google/1bf9IwUczdjwJPAh5', // Google Business Profile link (the Google Maps page for the business). Adds hasMap to the schema once filled in.
		'same_as'   => array( 'https://www.facebook.com/share/18pxGM9rPw/' ), // Other pages that are this business: Facebook, Instagram, Nextdoor, BBB. Adds sameAs to the schema.
		'review_url' => 'https://g.page/r/CRPj3YZ29f0LEBM/review', // Google "write a review" link. Then jimenezscapez.com/review (or /resena) goes straight to it.
		// Real customer reviews, copied word for word with the customer's OK. Shown under the estimate form.
		// Example: array( 'text' => 'Vicente rebuilt our patio...', 'name' => 'Maria G.', 'town' => 'Vineland' ).
		'reviews'   => array(
			// Sentences copied word for word from the Google review.
			array( 'text' => 'The quality of work exceeded my expectations, and the price was fair for the overall job. Excellent clean up skills too.', 'name' => 'Rick Royer', 'town' => '' ),
		),
		'hic'       => '', // NJ Home Improvement Contractor number. Shows in the footer once filled in.
		'lead_to'   => 'jimenzlandscape21@gmail.com',
		'locality'  => 'Bridgeton',
		'region'    => 'NJ',
		'country'   => 'US',
		'hours'     => array( 'days' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ), 'opens' => '07:00', 'closes' => '17:00' ),
		'counties'  => array( 'Cumberland County', 'Salem County', 'Gloucester County', 'Burlington County' ),
		'towns'     => array( 'Bridgeton', 'Vineland', 'Millville', 'Mullica Hill', 'Washington Township (Gloucester County)', 'Swedesboro', 'Woolwich Township' ),
		'languages' => array( 'en', 'es' ),
		'services'  => array(
			'landscape-design'          => 'Landscape design',
			'landscaping'               => 'Landscaping and lawn care',
			'hardscaping'               => 'Hardscaping',
			'pool-decking'              => 'Pool decking',
			'outdoor-living'            => 'Outdoor living',
			'decks'                     => 'Decks',
			'landscape-lighting'        => 'Landscape lighting',
			'water-and-fire-features'   => 'Water and fire features',
			'sod-aeration-overseeding'  => 'Sod, aeration and overseeding',
			'sprinkler-installation'    => 'Sprinkler installation',
			'snow-removal'              => 'Snow removal',
			'christmas-lights'          => 'Christmas lights',
			'retaining-walls'           => 'Retaining walls',
			'paver-driveways'           => 'Paver driveways',
		),
	);
	// Links and numbers the owner fills in under Settings > Jimenez Scapez (settings.php).
	$saved = get_option( 'jimenez_business_settings', array() );
	if ( is_array( $saved ) ) {
		foreach ( array( 'profile_url', 'review_url', 'hic' ) as $key ) {
			if ( ! empty( $saved[ $key ] ) ) {
				$defaults[ $key ] = (string) $saved[ $key ];
			}
		}
		if ( ! empty( $saved['same_as'] ) && is_array( $saved['same_as'] ) ) {
			$defaults['same_as'] = array_values( array_unique( array_merge( (array) $defaults['same_as'], $saved['same_as'] ) ) );
		}
	}
	return apply_filters( 'jimenez_business', $defaults );
}
