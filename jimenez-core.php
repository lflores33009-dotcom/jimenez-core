<?php
/**
 * Plugin Name: Jimenez Scapez Core
 * Description: Business details, schema markup, meta tags, breadcrumbs, the free-estimate form and the Projects gallery for jimenezscapez.com. Keeps working if the theme changes.
 * Version: 1.3.13
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * Author: Jimenez Scapez
 * License: GPL-2.0-or-later
 * Text Domain: jimenez-core
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JIMENEZ_CORE_DIR', __DIR__ );
define( 'JIMENEZ_CORE_VERSION', '1.3.13' );

require_once JIMENEZ_CORE_DIR . '/includes/business.php';
require_once JIMENEZ_CORE_DIR . '/includes/settings.php';
require_once JIMENEZ_CORE_DIR . '/includes/social.php';
require_once JIMENEZ_CORE_DIR . '/includes/indexnow.php';
require_once JIMENEZ_CORE_DIR . '/includes/seo.php';
require_once JIMENEZ_CORE_DIR . '/includes/estimate-form.php';
require_once JIMENEZ_CORE_DIR . '/includes/visibility.php';
require_once JIMENEZ_CORE_DIR . '/includes/hygiene.php';
require_once JIMENEZ_CORE_DIR . '/includes/projects.php';
require_once JIMENEZ_CORE_DIR . '/includes/spanish-page.php';
require_once JIMENEZ_CORE_DIR . '/includes/area-pages.php';
require_once JIMENEZ_CORE_DIR . '/includes/we-voice.php';
require_once JIMENEZ_CORE_DIR . '/includes/page-wording.php';
require_once JIMENEZ_CORE_DIR . '/includes/closing.php';
require_once JIMENEZ_CORE_DIR . '/includes/repairs.php';
require_once JIMENEZ_CORE_DIR . '/includes/updates.php';

register_activation_hook( __FILE__, function () {
	delete_option( 'jimenez_core_version' ); // Re-run the one-time setup in projects.php on the next load.
} );
