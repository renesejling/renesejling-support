<?php
/**
 * REST permission gate for drift-to-site calls (/health, /fix).
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

use RSSupport\Config;
use RSSupport\Domain\DomainNormalizer;
use WP_Error;
use WP_REST_Request;

/**
 * Order: setting -> IP whitelist -> signature (key id, time, domain) -> nonce replay.
 */
class Gate {

	const SETTING_OPTION = 'rssupport_allow_drift';
	const NONCE_TTL      = 600;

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
	 * Whether drift checks are allowed. On by default.
	 *
	 * @return bool
	 */
	public static function is_allowed(): bool {
		return '0' !== (string) get_option( self::SETTING_OPTION, '1' );
	}

	/**
	 * Permission callback.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function check( WP_REST_Request $request ) {
		if ( ! self::is_allowed() ) {
			return new WP_Error( 'rssupport_agent_disabled', 'Drift checks are disabled.', array( 'status' => 403 ) );
		}
		if ( ! $this->ip_allowed() ) {
			return $this->deny( 'ip' );
		}

		$keys = array();
		foreach ( $this->config->public_keys() as $public ) {
			$keys[ RequestVerifier::key_id( $public ) ] = $public;
		}

		$headers = array(
			'key_id'    => (string) $request->get_header( 'x-rs-key-id' ),
			'timestamp' => (string) $request->get_header( 'x-rs-timestamp' ),
			'nonce'     => (string) $request->get_header( 'x-rs-nonce' ),
			'signature' => (string) $request->get_header( 'x-rs-signature' ),
		);
		$domain  = ( new DomainNormalizer() )->normalize( home_url() );
		$result  = ( new RequestVerifier() )->verify( $headers, $request->get_method(), $request->get_route(), (string) $request->get_body(), $domain, time(), $keys );

		if ( 'skew' === $result ) {
			// Own time in the error makes sites with a wrong clock easy to find.
			return $this->deny( 'skew', array( 'site_time' => time() ) );
		}
		if ( 'ok' !== $result ) {
			return $this->deny( $result );
		}

		$transient = 'rssupport_nonce_' . md5( $headers['nonce'] );
		if ( false !== get_transient( $transient ) ) {
			return $this->deny( 'replay' );
		}
		set_transient( $transient, 1, self::NONCE_TTL );

		return true;
	}

	/**
	 * Optional IP whitelist from RSSUPPORT_DRIFT_IPS (comma separated).
	 *
	 * @return bool
	 */
	private function ip_allowed(): bool {
		if ( ! defined( 'RSSUPPORT_DRIFT_IPS' ) || ! is_string( RSSUPPORT_DRIFT_IPS ) || '' === trim( RSSUPPORT_DRIFT_IPS ) ) {
			return true;
		}
		$list = array_map( 'trim', explode( ',', RSSUPPORT_DRIFT_IPS ) );
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		return in_array( $ip, $list, true );
	}

	/**
	 * Generic denial. Reason goes in the code only, never in details about keys.
	 *
	 * @param string               $reason Reason.
	 * @param array<string, mixed> $extra  Extra data.
	 * @return WP_Error
	 */
	private function deny( string $reason, array $extra = array() ): WP_Error {
		return new WP_Error( 'rssupport_agent_' . $reason, 'Request rejected.', array( 'status' => 403 ) + $extra );
	}
}
