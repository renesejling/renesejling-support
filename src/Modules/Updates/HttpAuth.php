<?php
/**
 * Adds the Bearer header to requests to the update server, and only to those.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Updates;

use RSSupport\Plugin;
use RSSupport\Updates\PackageUrlPolicy;

/**
 * Hook: http_request_args( array $parsed_args, string $url ).
 */
class HttpAuth {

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
		add_filter( 'http_request_args', array( $this, 'add_auth' ), 10, 2 );
	}

	/**
	 * Adds Authorization and X-RSSupport-Site for HTTPS requests to the exact update server host.
	 * Redirects are disabled so the header can never follow a redirect to another host.
	 *
	 * @param mixed  $args Request arguments.
	 * @param string $url  Request URL.
	 * @return mixed
	 */
	public function add_auth( $args, $url ) {
		$key = $this->plugin->config()->key();
		if ( '' === $key || ! is_array( $args ) || ! is_string( $url ) ) {
			return $args;
		}
		if ( ! ( new PackageUrlPolicy() )->is_allowed( $url, $this->plugin->config()->server_url() ) ) {
			return $args;
		}

		$headers = isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array();

		$headers['Authorization']    = 'Bearer ' . $key;
		$headers['X-RSSupport-Site'] = home_url();
		$args['headers']             = $headers;
		$args['sslverify']           = true;
		$args['redirection']         = 0;

		return $args;
	}
}
