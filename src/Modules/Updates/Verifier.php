<?php
/**
 * Verifies the sha256 of every package downloaded from the update server. Fails closed.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Updates;

use RSSupport\Plugin;
use RSSupport\Updates\HashCheck;
use RSSupport\Updates\PackageUrlPolicy;

/**
 * Hook: upgrader_pre_download( false|string|WP_Error $reply, string $package, WP_Upgrader $upgrader, array $hook_extra ).
 */
class Verifier {

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Registers the hook.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'upgrader_pre_download', array( $this, 'download' ), 10, 2 );
	}

	/**
	 * Downloads and checks packages that live on the update server. Other packages are left to WordPress.
	 *
	 * @param mixed  $reply   Short-circuit value.
	 * @param string $package Package URL.
	 * @return mixed File path on success, WP_Error on failure, or the unchanged reply for foreign packages.
	 */
	public function download( $reply, $package ) {
		if ( false !== $reply || ! is_string( $package ) ) {
			return $reply;
		}
		if ( ! ( new PackageUrlPolicy() )->is_allowed( $package, $this->plugin->config()->server_url() ) ) {
			return $reply;
		}

		$state    = $this->plugin->state()->all();
		$expected = isset( $state['packages'][ $package ] ) ? (string) $state['packages'][ $package ] : '';
		if ( '' === $expected ) {
			return new \WP_Error( 'rssupport_unknown_package', __( 'Pakken findes ikke i det verificerede manifest.', 'renesejling-support' ) );
		}

		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$file = download_url( $package, 300 );
		if ( is_wp_error( $file ) ) {
			return $file;
		}

		if ( ! ( new HashCheck() )->matches( $file, $expected ) ) {
			wp_delete_file( $file );

			return new \WP_Error( 'rssupport_hash_mismatch', __( 'Pakkens sha256 stemmer ikke med manifestet. Opdateringen er afbrudt.', 'renesejling-support' ) );
		}

		return $file;
	}
}
