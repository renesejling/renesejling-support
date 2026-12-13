<?php
/**
 * Module "updates": fetches updates from the update server instead of from the vendors.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Updates;

use RSSupport\Modules\ModuleInterface;
use RSSupport\Plugin;

/**
 * Registers cron, injection, auth and verification.
 */
class UpdatesModule implements ModuleInterface {

	const CRON_HOOK = 'rssupport_fetch_manifest';

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Injector.
	 *
	 * @var Injector
	 */
	private $injector;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin   = $plugin;
		$this->injector = new Injector( $plugin );
	}

	/**
	 * Machine id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'updates';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Opdateringer', 'renesejling-support' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description(): string {
		return __( 'Henter godkendte opdateringer til premium-plugins fra opdateringsserveren.', 'renesejling-support' );
	}

	/**
	 * Injector, for the settings page.
	 *
	 * @return Injector
	 */
	public function injector(): Injector {
		return $this->injector;
	}

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function boot(): void {
		add_action( self::CRON_HOOK, array( $this, 'cron_refresh' ) );
		// Dry-run log is gone with dry-run mode; remove the leftover option (no-op once deleted).
		delete_option( 'rssupport_dry_run_log' );
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', self::CRON_HOOK );
		}

		( new HttpAuth( $this->plugin ) )->register();
		( new Verifier( $this->plugin ) )->register();
		( new Reporter( $this->plugin ) )->register();
		$this->injector->register();
	}

	/**
	 * Cron callback: refreshes the manifest regardless of cache age, unless backing off after an error.
	 *
	 * @return void
	 */
	public function cron_refresh(): void {
		if ( '' === $this->plugin->config()->key() || false !== get_transient( \RSSupport\Api\Client::BACKOFF_TRANSIENT ) ) {
			return;
		}

		$this->plugin->client()->refresh();
	}
}
