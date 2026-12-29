<?php
/**
 * Plugin Name:       ReneSejling.dk Support & Opdateringer
 * Description:       Support og kontrollerede opdateringer fra ReneSejling.dk.
 * Version:           1.0.11
 * Author:            René Sejling
 * Author URI:        https://renesejling.dk
 * Update URI:        https://updates.renesejling.dk
 * Text Domain:       renesejling-support
 * Domain Path:       /languages
 * Requires PHP:      7.4
 * Requires at least: 6.6
 *
 * @package RSSupport
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RSSUPPORT_VERSION', '1.0.11' );
define( 'RSSUPPORT_FILE', __FILE__ );

// Never take a site down: without the Composer autoloader the plugin does nothing.
$rssupport_autoload = __DIR__ . '/vendor/autoload.php';
if ( is_readable( $rssupport_autoload ) ) {
	require_once $rssupport_autoload;

	register_deactivation_hook(
		__FILE__,
		static function () {
			wp_clear_scheduled_hook( 'rssupport_fetch_manifest' );
		}
	);

	add_action(
		'plugins_loaded',
		static function () {
			\RSSupport\Plugin::boot();
			\RSSupport\Updates\SelfUpdater::register( RSSUPPORT_FILE );
		}
	);
}
