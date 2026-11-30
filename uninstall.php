<?php
/**
 * Removes options, transients and cron events when the plugin is deleted.
 *
 * @package RSSupport
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'rssupport_state', 'rssupport_modules', 'rssupport_excluded_plugins', 'rssupport_dry_run_log' ) as $rssupport_option ) {
	delete_option( $rssupport_option );
}
foreach ( array( 'rssupport_manifest', 'rssupport_backoff' ) as $rssupport_transient ) {
	delete_transient( $rssupport_transient );
}
wp_clear_scheduled_hook( 'rssupport_fetch_manifest' );
