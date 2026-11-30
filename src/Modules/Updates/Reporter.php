<?php
/**
 * Reports update results and deactivations to the update server. Only for plugins in the manifest.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Updates;

use RSSupport\Plugin;
use RSSupport\Report\ReportBuilder;

/**
 * Hooks (verified against WordPress source): upgrader_pre_install( $response, $hook_extra ),
 * upgrader_process_complete( $upgrader, $hook_extra ), upgrader_install_package_result( $result, $hook_extra ),
 * deactivated_plugin( $plugin, $network_deactivating ). rssupport_download_failed is our own action from Verifier.
 */
class Reporter {

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Versions before an update, by basename.
	 *
	 * @var array<string, string>
	 */
	private $old_versions = array();

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'upgrader_pre_install', array( $this, 'remember_version' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( $this, 'after_update' ), 10, 2 );
		add_filter( 'upgrader_install_package_result', array( $this, 'install_result' ), 10, 2 );
		add_action( 'rssupport_download_failed', array( $this, 'download_failed' ), 10, 2 );
		add_action( 'deactivated_plugin', array( $this, 'deactivated' ) );
	}

	/**
	 * Stores the current version before the package is installed.
	 *
	 * @param mixed $response   Response (passed through).
	 * @param mixed $hook_extra Hook extra.
	 * @return mixed
	 */
	public function remember_version( $response, $hook_extra = array() ) {
		foreach ( $this->manifest_basenames( $hook_extra ) as $basename ) {
			$this->old_versions[ $basename ] = $this->version_of( $basename );
		}

		return $response;
	}

	/**
	 * Reports successful updates.
	 *
	 * @param mixed $upgrader   Upgrader (unused).
	 * @param mixed $hook_extra Hook extra.
	 * @return void
	 */
	public function after_update( $upgrader, $hook_extra = array() ): void {
		if ( ! is_array( $hook_extra ) || 'update' !== ( $hook_extra['action'] ?? '' ) ) {
			return;
		}

		foreach ( $this->manifest_basenames( $hook_extra ) as $basename ) {
			$from = $this->old_versions[ $basename ] ?? '';
			$to   = $this->version_of( $basename );
			if ( '' !== $to && $to !== $from ) {
				$this->send( 'update_ok', $basename, $from, $to, '' );
			}
		}
	}

	/**
	 * Reports a failed installation.
	 *
	 * @param mixed $result     Install result.
	 * @param mixed $hook_extra Hook extra.
	 * @return mixed
	 */
	public function install_result( $result, $hook_extra = array() ) {
		if ( is_wp_error( $result ) ) {
			$this->download_failed( $hook_extra, $result->get_error_message() );
		}

		return $result;
	}

	/**
	 * Reports a failed download or installation.
	 *
	 * @param mixed  $hook_extra Hook extra.
	 * @param string $message    Error message.
	 * @return void
	 */
	public function download_failed( $hook_extra, $message ): void {
		foreach ( $this->manifest_basenames( $hook_extra ) as $basename ) {
			$this->send( 'update_failed', $basename, $this->version_of( $basename ), '', '', (string) $message );
		}
	}

	/**
	 * Reports a deactivation.
	 *
	 * @param mixed $plugin Plugin basename.
	 * @return void
	 */
	public function deactivated( $plugin ): void {
		if ( ! is_string( $plugin ) || ! in_array( $plugin, $this->all_manifest_basenames(), true ) ) {
			return;
		}

		$user = wp_get_current_user()->user_login;
		$this->send( 'deactivated', $plugin, $this->version_of( $plugin ), '', (string) $user );
	}

	/**
	 * Basenames of the manifest.
	 *
	 * @return string[]
	 */
	private function all_manifest_basenames(): array {
		$manifest = $this->plugin->client()->cached_manifest();
		$plugins  = is_array( $manifest ) && isset( $manifest['plugins'] ) && is_array( $manifest['plugins'] ) ? $manifest['plugins'] : array();
		$out      = array();
		foreach ( $plugins as $entry ) {
			if ( is_array( $entry ) && isset( $entry['basename'] ) && is_string( $entry['basename'] ) ) {
				$out[] = $entry['basename'];
			}
		}

		return $out;
	}

	/**
	 * Plugins in the hook extra (single or bulk) that are also in the manifest.
	 *
	 * @param mixed $hook_extra Hook extra.
	 * @return string[]
	 */
	private function manifest_basenames( $hook_extra ): array {
		if ( ! is_array( $hook_extra ) || 'plugin' !== ( $hook_extra['type'] ?? '' ) ) {
			return array();
		}

		$found = array();
		if ( isset( $hook_extra['plugin'] ) && is_string( $hook_extra['plugin'] ) ) {
			$found[] = $hook_extra['plugin'];
		}
		if ( isset( $hook_extra['plugins'] ) && is_array( $hook_extra['plugins'] ) ) {
			foreach ( $hook_extra['plugins'] as $item ) {
				if ( is_string( $item ) ) {
					$found[] = $item;
				}
			}
		}

		return array_values( array_intersect( array_unique( $found ), $this->all_manifest_basenames() ) );
	}

	/**
	 * Installed version of a plugin, read from disk.
	 *
	 * @param string $basename Basename.
	 * @return string
	 */
	private function version_of( string $basename ): string {
		$file = WP_PLUGIN_DIR . '/' . $basename;
		if ( ! is_readable( $file ) ) {
			return '';
		}
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$data = get_plugin_data( $file, false, false );

		return (string) $data['Version'];
	}

	/**
	 * Builds and sends a report.
	 *
	 * @param string $type    Type.
	 * @param string $plugin  Basename.
	 * @param string $from    Old version.
	 * @param string $to      New version.
	 * @param string $user    User login.
	 * @param string $message Message.
	 * @return void
	 */
	private function send( string $type, string $plugin, string $from, string $to, string $user, string $message = '' ): void {
		$this->plugin->client()->report( ( new ReportBuilder() )->build( $type, $plugin, $from, $to, $user, $message ) );
	}
}
