<?php
/**
 * One-click updates from GitHub. WordPress shows "Update now" on the Plugins screen
 * (and Dashboard > Updates) whenever a newer version is tagged in the GitHub repository.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once JIMENEZ_CORE_DIR . '/lib/plugin-update-checker/plugin-update-checker.php';

use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

add_action( 'plugins_loaded', function () {
	$checker = PucFactory::buildUpdateChecker(
		'https://github.com/lflores33009-dotcom/jimenez-core/',
		JIMENEZ_CORE_DIR . '/jimenez-core.php',
		'jimenez-core'
	);
	$checker->setBranch( 'main' );
}, 5 );
