<?php
/**
 * REST routes for drift: /health. Always registered, but locked by Gate.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

use RSSupport\Config;
use WP_REST_Server;

/**
 * Registers the agent routes.
 */
class Rest {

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
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function routes(): void {
		register_rest_route(
			'rssupport/v1',
			'/health',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'health' ),
				'permission_callback' => array( new Gate( $this->config ), 'check' ),
			)
		);
	}

	/**
	 * Health report.
	 *
	 * @return array<string, mixed>
	 */
	public function health(): array {
		return ( new Health() )->report();
	}
}
