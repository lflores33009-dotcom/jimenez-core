<?php
/**
 * A visible Facebook link wherever the phone and email are listed together (footer and contact page).
 * Uses the Facebook address in Settings > Jimenez Scapez, or the built-in one.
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
	$links = preg_grep( '#^https://(www\.|m\.)?facebook\.com/#i', (array) $b['same_as'] );
	if ( ! $links ) {
		return $html;
	}
	// The owner's saved link comes after the built-in one, so take the last.
	$link = sprintf( '<br><a class="js-facebook" href="%s" target="_blank" rel="noopener">Facebook</a>', esc_url( end( $links ) ) );
	return preg_replace( '#</p>(?!.*</p>)#s', $link . '</p>', $html, 1 );
} );
