<?php
/**
 * Settings > Jimenez Scapez: links and numbers the owner can change without code.
 * Google profile link, Google review link, other profiles (Facebook, Yelp...) and the NJ HIC number.
 * They feed the schema (sameAs, hasMap), /review and /resena, the footer license line and llms.txt.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clean the saved settings.
 *
 * @param mixed $input Raw form input.
 * @return array
 */
function jimenez_sanitize_business_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$https = function ( $url ) {
		$url = esc_url_raw( trim( (string) $url ), array( 'https' ) );
		return ( $url && wp_http_validate_url( $url ) ) ? $url : '';
	};
	$same_as = array();
	foreach ( preg_split( '/[\r\n]+/', isset( $input['same_as'] ) ? (string) $input['same_as'] : '' ) as $line ) {
		$url = $https( $line );
		if ( $url ) {
			$same_as[] = $url;
		}
	}
	$hic = isset( $input['hic'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $input['hic'] ) ) : '';
	return array(
		'profile_url' => $https( isset( $input['profile_url'] ) ? $input['profile_url'] : '' ),
		'review_url'  => $https( isset( $input['review_url'] ) ? $input['review_url'] : '' ),
		'same_as'     => array_slice( array_values( array_unique( $same_as ) ), 0, 15 ),
		'hic'         => substr( $hic, 0, 20 ),
		'njtc'        => substr( preg_replace( '/[^0-9]/', '', isset( $input['njtc'] ) ? (string) $input['njtc'] : '' ), 0, 12 ),
	);
}

add_action( 'admin_init', function () {
	register_setting( 'jimenez_business', 'jimenez_business_settings', array(
		'type'              => 'array',
		'sanitize_callback' => 'jimenez_sanitize_business_settings',
		'default'           => array(),
	) );
} );

/* A changed link changes the schema on every page, and the llms.txt: let search engines know. */
add_action( 'update_option_jimenez_business_settings', function () {
	if ( function_exists( 'jimenez_indexnow_submit' ) ) {
		jimenez_indexnow_submit( array( home_url( '/' ), home_url( '/llms.txt' ) ) );
	}
} );

add_action( 'admin_menu', function () {
	add_options_page( 'Jimenez Scapez', 'Jimenez Scapez', 'manage_options', 'jimenez-business', 'jimenez_render_business_settings' );
} );

add_filter( 'plugin_action_links_jimenez-core/jimenez-core.php', function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=jimenez-business' ) ) . '">Settings</a>' );
	return $links;
} );

/** The settings screen. */
function jimenez_render_business_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s       = wp_parse_args( (array) get_option( 'jimenez_business_settings', array() ), array( 'profile_url' => '', 'review_url' => '', 'same_as' => array(), 'hic' => '', 'njtc' => '' ) );
	$review  = home_url( '/review' );
	$checks  = array(
		array( ! empty( $s['profile_url'] ), 'Google Business Profile link' ),
		array( ! empty( $s['review_url'] ), 'Google review link (makes ' . $review . ' work)' ),
		array( count( (array) $s['same_as'] ) >= 3, 'At least 3 other profiles (Facebook, Yelp, Bing Places, Nextdoor, Houzz, BBB...)' ),
		array( ! empty( $s['hic'] ), 'NJ Home Improvement Contractor number' ),
	);
	?>
	<div class="wrap">
		<h1>Jimenez Scapez</h1>
		<p>Paste the links here once and the whole site uses them: Google's business data, the review short link, the footer and the AI summary at <a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" rel="noopener">/llms.txt</a>.</p>
		<ul style="list-style:none;padding:0">
			<?php foreach ( $checks as $c ) : ?>
				<li><?php echo $c[0] ? '&#9989;' : '&#11036;'; ?> <?php echo esc_html( $c[1] ); ?></li>
			<?php endforeach; ?>
		</ul>
		<form method="post" action="options.php">
			<?php settings_fields( 'jimenez_business' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="js-profile">Google Business Profile link</label></th>
					<td><input type="url" id="js-profile" class="large-text" name="jimenez_business_settings[profile_url]" value="<?php echo esc_attr( $s['profile_url'] ); ?>" placeholder="https://maps.app.goo.gl/...">
					<p class="description">On your phone: open the profile in Google Maps, tap Share, Copy link.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="js-review">Google review link</label></th>
					<td><input type="url" id="js-review" class="large-text" name="jimenez_business_settings[review_url]" value="<?php echo esc_attr( $s['review_url'] ); ?>" placeholder="https://g.page/r/.../review">
					<p class="description">In your Google profile: Ask for reviews, copy the link. Then <code><?php echo esc_html( $review ); ?></code> and <code><?php echo esc_html( home_url( '/resena' ) ); ?></code> go straight to it.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="js-sameas">Other profiles</label></th>
					<td><textarea id="js-sameas" class="large-text" rows="6" name="jimenez_business_settings[same_as]" placeholder="https://www.facebook.com/...&#10;https://www.yelp.com/biz/...&#10;https://www.houzz.com/pro/..."><?php echo esc_textarea( implode( "\n", (array) $s['same_as'] ) ); ?></textarea>
					<p class="description">One link per line: Facebook, Instagram, Yelp, Nextdoor, Houzz, BBB, Angi. Only profiles that are this business.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="js-hic">NJ HIC number</label></th>
					<td><input type="text" id="js-hic" class="regular-text" name="jimenez_business_settings[hic]" value="<?php echo esc_attr( $s['hic'] ); ?>" placeholder="13VH00000000">
					<p class="description">Home Improvement Contractor registration. Shows in the footer and the AI summary.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="js-njtc">NJTC number (tree work)</label></th>
					<td><input type="text" id="js-njtc" class="regular-text" name="jimenez_business_settings[njtc]" value="<?php echo esc_attr( $s['njtc'] ); ?>">
					<p class="description">NJ Board of Tree Experts business registration. New Jersey requires it on tree service advertising. Digits only. Shows in the footer and under the forms.</p></td>
				</tr>
			</table>
			<?php submit_button( 'Save' ); ?>
		</form>
	</div>
	<?php
}
