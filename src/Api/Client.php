<?php
/**
 * HTTP client for the update server.
 *
 * @package RSSupport
 */

namespace RSSupport\Api;

use RSSupport\Config;
use RSSupport\State;

/**
 * Fetches and verifies the manifest, caches it, and sends reports. Never throws and never shows anything to customers.
 */
class Client {

	const TRANSIENT         = 'rssupport_manifest';
	const BACKOFF_TRANSIENT = 'rssupport_backoff';
	const CACHE_SECONDS     = 6 * HOUR_IN_SECONDS;
	const BACKOFF_SECONDS   = 15 * MINUTE_IN_SECONDS;
	const TIMEOUT           = 8;

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * State.
	 *
	 * @var State
	 */
	private $state;

	/**
	 * Constructor.
	 *
	 * @param Config $config Config.
	 * @param State  $state  State.
	 */
	public function __construct( Config $config, State $state ) {
		$this->config = $config;
		$this->state  = $state;
	}

	/**
	 * Verified manifest from the cache only. Never makes an HTTP request.
	 *
	 * @return array<string, mixed>|null
	 */
	public function cached_manifest(): ?array {
		$cached = get_transient( self::TRANSIENT );

		return is_array( $cached ) ? $cached : null;
	}

	/**
	 * Whether a refresh is due: cache expired and no backoff.
	 *
	 * @return bool
	 */
	public function refresh_due(): bool {
		return '' !== $this->config->key() && false === get_transient( self::TRANSIENT ) && false === get_transient( self::BACKOFF_TRANSIENT );
	}

	/**
	 * Fetches the manifest, verifies it and caches it. On any failure the old cache is kept.
	 *
	 * @return string Result code: ok, no_key, http_error, auth_failed, or a ManifestVerifier status.
	 */
	public function refresh(): string {
		if ( '' === $this->config->key() ) {
			return $this->finish( 'no_key', false );
		}

		$response = wp_remote_get(
			$this->config->server_url() . '/wp-json/rssupport/v1/manifest',
			array(
				'timeout'     => self::TIMEOUT,
				'redirection' => 0,
				'sslverify'   => true,
				'headers'     => $this->headers() + array(
					'X-RSSupport-WP'     => $this->short( get_bloginfo( 'version' ) ),
					'X-RSSupport-PHP'    => $this->short( PHP_VERSION ),
					'X-RSSupport-Plugin' => $this->short( RSSUPPORT_VERSION ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->finish( 'http_error', true );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 401 === $code || 403 === $code ) {
			return $this->finish( 'auth_failed', true );
		}
		if ( 200 !== $code ) {
			return $this->finish( 'http_error', true );
		}

		$state  = $this->state->all();
		$result = ( new ManifestVerifier() )->verify(
			(string) wp_remote_retrieve_body( $response ),
			(string) wp_remote_retrieve_header( $response, 'x-rssupport-signature' ),
			$this->config->public_keys(),
			home_url(),
			$state['last_generated']
		);

		if ( ManifestVerifier::OK !== $result['status'] || null === $result['manifest'] ) {
			return $this->finish( $result['status'], true );
		}

		$manifest = $result['manifest'];
		set_transient( self::TRANSIENT, $manifest, self::CACHE_SECONDS );
		$this->state->update(
			array(
				'last_generated' => $manifest['generated'],
				'packages'       => $this->package_hashes( $manifest ),
				'last_ok'        => time(),
			)
		);

		return $this->finish( 'ok', false );
	}

	/**
	 * Sends a report. Non-blocking with a short timeout. Failures are ignored.
	 *
	 * @param string $json Body from ReportBuilder.
	 * @return void
	 */
	public function report( string $json ): void {
		if ( '' === $json || '' === $this->config->key() ) {
			return;
		}

		wp_remote_post(
			$this->config->server_url() . '/wp-json/rssupport/v1/report',
			array(
				'timeout'     => 3,
				'blocking'    => false,
				'redirection' => 0,
				'sslverify'   => true,
				'headers'     => $this->headers() + array( 'Content-Type' => 'application/json' ),
				'body'        => $json,
			)
		);
	}

	/**
	 * Auth headers. The key is only placed in the request, never stored or logged.
	 *
	 * @return array<string, string>
	 */
	private function headers(): array {
		return array(
			'Authorization'    => 'Bearer ' . $this->config->key(),
			'X-RSSupport-Site' => home_url(),
		);
	}

	/**
	 * Limits a header value to what the server accepts.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private function short( string $value ): string {
		return substr( (string) preg_replace( '/[^0-9A-Za-z.\\-+]/', '', $value ), 0, 20 );
	}

	/**
	 * Map of package URL => sha256 for the Verifier.
	 *
	 * @param array<string, mixed> $manifest Verified manifest.
	 * @return array<string, string>
	 */
	private function package_hashes( array $manifest ): array {
		$map = array();
		foreach ( $manifest['plugins'] as $plugin ) {
			if ( is_array( $plugin ) && isset( $plugin['package'], $plugin['sha256'] ) && is_string( $plugin['package'] ) && is_string( $plugin['sha256'] ) ) {
				$map[ $plugin['package'] ] = $plugin['sha256'];
			}
		}

		return $map;
	}

	/**
	 * Records the result and sets backoff after a failure.
	 *
	 * @param string $result  Result code.
	 * @param bool   $backoff Whether to back off.
	 * @return string
	 */
	private function finish( string $result, bool $backoff ): string {
		$this->state->update(
			array(
				'last_fetch'  => time(),
				'last_result' => $result,
			)
		);
		if ( $backoff ) {
			set_transient( self::BACKOFF_TRANSIENT, 1, self::BACKOFF_SECONDS );
		}

		return $result;
	}
}
