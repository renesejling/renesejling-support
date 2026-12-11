<?php
/**
 * REST routes for drift: /health. Always registered, but locked by Gate.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

use RSSupport\Config;
use WP_Error;
use WP_REST_Request;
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
		register_rest_route(
			'rssupport/v1',
			'/fix',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'fix' ),
				'permission_callback' => array( new Gate( $this->config ), 'check' ),
			)
		);
	}

	/**
	 * Runs a whitelisted fix. Anything else is 400.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|WP_Error
	 */
	public function fix( WP_REST_Request $request ) {
		$data = json_decode( (string) $request->get_body(), true );
		$code = ( new FixRules() )->validate( $data );
		if ( 'ok' !== $code ) {
			return new WP_Error( 'rssupport_fix_' . $code, 'Invalid fix request.', array( 'status' => 400 ) );
		}

		return ( new Fixer() )->run( $data );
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
