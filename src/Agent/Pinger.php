<?php
/**
 * Tells drift about updates and sends a daily heartbeat. Authenticates with the site key as Bearer, like /report.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

use RSSupport\Config;

/**
 * Non-blocking, failures ignored. Drift runs on the same installation as the update server.
 */
class Pinger {

	const JOB       = 'rssupport_agent_ping';
	const HEARTBEAT = 'rssupport_agent_heartbeat';
	const SNAPSHOT  = 'rssupport_agent_versions';
	const DELAY     = 60;

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Constructor.
	 *
	 * @param Config $config Config.
	 */
	public function __construct( Config $config ) {
		$this->config = $config;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'upgrader_process_complete', array( $this, 'schedule_after_upgrade' ), 20, 2 );
		add_action( 'automatic_updates_complete', array( $this, 'schedule_after_auto' ), 20 );
		add_action( self::JOB, array( $this, 'send_updated' ), 10, 2 );
		add_action( self::HEARTBEAT, array( $this, 'send_heartbeat' ) );
		add_action( 'init', array( $this, 'ensure_heartbeat' ) );
	}

	/**
	 * Schedules the ping 60 seconds after an upgrade. Duplicates collapse into one job.
	 *
	 * @param mixed $upgrader   Upgrader.
	 * @param mixed $hook_extra Context.
	 * @return void
	 */
	public function schedule_after_upgrade( $upgrader = null, $hook_extra = array() ): void {
		$type = is_array( $hook_extra ) && isset( $hook_extra['type'] ) && is_string( $hook_extra['type'] ) ? sanitize_key( $hook_extra['type'] ) : 'plugin';
		// Read now: the ping is sent later from cron, where the context is gone.
		$by = 'unknown';
		if ( doing_action( 'wp_maybe_auto_update' ) ) {
			$by = 'auto';
		} elseif ( is_admin() && is_user_logged_in() ) {
			$by = 'wp-admin';
		}
		$this->schedule( $type, $by );
	}

	/**
	 * Automatic updates.
	 *
	 * @return void
	 */
	public function schedule_after_auto(): void {
		$this->schedule( 'auto', 'auto' );
	}

	/**
	 * Daily heartbeat scheduling.
	 *
	 * @return void
	 */
	public function ensure_heartbeat(): void {
		if ( '' === $this->config->key() ) {
			return;
		}
		if ( ! wp_next_scheduled( self::HEARTBEAT ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'daily', self::HEARTBEAT );
		}
		// Seed the snapshot once, so the first update ping has "from" versions.
		if ( false === get_option( self::SNAPSHOT, false ) && ! wp_doing_ajax() && ! wp_doing_cron() ) {
			update_option( self::SNAPSHOT, $this->versions(), false );
		}
	}

	/**
	 * Sends the update ping with plugins that changed since the last snapshot.
	 *
	 * @param string $type Update type.
	 * @param string $by   Who updated: wp-admin, auto or unknown.
	 * @return void
	 */
	public function send_updated( $type = 'plugin', $by = 'unknown' ): void {
		$before = get_option( self::SNAPSHOT, array() );
		$now    = $this->versions();
		update_option( self::SNAPSHOT, $now, false );

		$this->post(
			'/agent/updated',
			array(
				'type'  => is_string( $type ) ? $type : 'plugin',
				'by'    => is_string( $by ) ? $by : 'unknown',
				'items' => ( new VersionDiff() )->changed( is_array( $before ) ? $before : array(), $now ),
			)
		);
	}

	/**
	 * Daily heartbeat. Also refreshes the snapshot so "from" versions are right.
	 *
	 * @return void
	 */
	public function send_heartbeat(): void {
		update_option( self::SNAPSHOT, $this->versions(), false );
		$this->post( '/agent/heartbeat', array( 'agent_version' => defined( 'RSSUPPORT_VERSION' ) ? RSSUPPORT_VERSION : '' ) );
	}

	/**
	 * Schedules one job.
	 *
	 * @param string $type Update type.
	 * @param string $by   Who updated.
	 * @return void
	 */
	private function schedule( string $type, string $by ): void {
		if ( '' === $this->config->key() ) {
			return;
		}
		if ( ! wp_next_scheduled( self::JOB, array( $type, $by ) ) ) {
			wp_schedule_single_event( time() + self::DELAY, self::JOB, array( $type, $by ) );
		}
	}

	/**
	 * Active and inactive plugin versions by slug (folder name, or file name for single-file plugins).
	 *
	 * @return array<string, string>
	 */
	private function versions(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		wp_clean_plugins_cache( false );
		$out = array();
		foreach ( get_plugins() as $file => $data ) {
			$slug         = false !== strpos( $file, '/' ) ? strtok( $file, '/' ) : basename( $file, '.php' );
			$out[ $slug ] = (string) $data['Version'];
		}

		return $out;
	}

	/**
	 * Non-blocking signed-in POST to drift. HTTPS only, no redirects.
	 *
	 * @param string               $path Route below /wp-json/rs-drift/v1.
	 * @param array<string, mixed> $body Body.
	 * @return void
	 */
	private function post( string $path, array $body ): void {
		if ( '' === $this->config->key() ) {
			return;
		}

		wp_remote_post(
			$this->config->server_url() . '/wp-json/rs-drift/v1' . $path,
			array(
				'timeout'     => 3,
				'blocking'    => false,
				'redirection' => 0,
				'sslverify'   => true,
				'headers'     => array(
					'Authorization'    => 'Bearer ' . $this->config->key(),
					'X-RSSupport-Site' => home_url(),
					'Content-Type'     => 'application/json',
				),
				'body'        => (string) wp_json_encode( $body ),
			)
		);
	}
}
