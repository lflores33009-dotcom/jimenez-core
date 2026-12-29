<?php
/**
 * Visible Google and Facebook links wherever the phone and email are listed together (footer and contact page).
 * Uses the addresses in Settings > Jimenez Scapez, or the built-in ones.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'render_block_core/paragraph', function ( $html ) {
	if ( is_admin() || false === strpos( $html, 'class="js-call"' ) || false === strpos( $html, 'href="mailto:' ) ) {
		return $html;
	}
	$b     = jimenez_business();
	$links = '';
	if ( ! empty( $b['profile_url'] ) ) {
		$links .= sprintf( '<br><a class="js-google" href="%s" target="_blank" rel="noopener">Google</a>', esc_url( $b['profile_url'] ) );
	}
	$facebook = preg_grep( '#^https://(www\.|m\.)?facebook\.com/#i', (array) $b['same_as'] );
	if ( $facebook ) {
		// The owner's saved link comes after the built-in one, so take the last.
		$links .= sprintf( '<br><a class="js-facebook" href="%s" target="_blank" rel="noopener">Facebook</a>', esc_url( end( $facebook ) ) );
	}
	if ( ! $links ) {
		return $html;
	}
	return preg_replace( '#</p>(?!.*</p>)#s', $links . '</p>', $html, 1 );
} );
