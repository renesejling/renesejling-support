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
		add_filter( 'upgrader_pre_download', array( $this, 'download' ), 10, 4 );
	}

	/**
	 * Announces a failed download so the Reporter can report it.
	 *
	 * @param mixed  $hook_extra Hook extra from the upgrader.
	 * @param string $message    Error message.
	 * @return \WP_Error
	 */
	private function fail( $hook_extra, string $message ): \WP_Error {
		do_action( 'rssupport_download_failed', is_array( $hook_extra ) ? $hook_extra : array(), $message );

		return new \WP_Error( 'rssupport_download_failed', $message );
	}

	/**
	 * Downloads and checks packages that live on the update server. Other packages are left to WordPress.
	 *
	 * @param mixed  $reply   Short-circuit value.
	 * @param string $package Package URL.
	 * @param mixed  $upgrader Upgrader (unused).
	 * @param mixed  $hook_extra Hook extra.
	 * @return mixed File path on success, WP_Error on failure, or the unchanged reply for foreign packages.
	 */
	public function download( $reply, $package, $upgrader = null, $hook_extra = array() ) {
		if ( false !== $reply || ! is_string( $package ) ) {
			return $reply;
		}
		if ( ! ( new PackageUrlPolicy() )->is_allowed( $package, $this->plugin->config()->server_url() ) ) {
			return $reply;
		}

		$state    = $this->plugin->state()->all();
		$expected = isset( $state['packages'][ $package ] ) ? (string) $state['packages'][ $package ] : '';
		if ( '' === $expected ) {
			return $this->fail( $hook_extra, __( 'Pakken findes ikke i det verificerede manifest.', 'renesejling-support' ) );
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

			return $this->fail( $hook_extra, __( 'Pakkens kontrolsum (SHA-256) stemmer ikke med manifestet. Opdateringen er afbrudt.', 'renesejling-support' ) );
		}

		return $file;
	}
}
