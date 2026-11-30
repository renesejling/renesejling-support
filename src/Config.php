<?php
/**
 * Configuration from wp-config.php constants.
 *
 * @package RSSupport
 */

namespace RSSupport;

use RSSupport\Api\TrustedKeys;

/**
 * Reads RSSUPPORT_* constants. The site key is only ever read here, never stored or logged.
 */
class Config {

	const DEFAULT_SERVER = 'https://updates.renesejling.dk';

	/**
	 * Site key from wp-config.php, or an empty string.
	 *
	 * @return string
	 */
	public function key(): string {
		return defined( 'RSSUPPORT_KEY' ) && is_string( RSSUPPORT_KEY ) ? trim( RSSUPPORT_KEY ) : '';
	}

	/**
	 * Update server URL without trailing slash. Anything but HTTPS falls back to the default.
	 *
	 * @return string
	 */
	public function server_url(): string {
		$url = defined( 'RSSUPPORT_SERVER' ) && is_string( RSSUPPORT_SERVER ) ? trim( RSSUPPORT_SERVER ) : '';
		if ( 0 !== stripos( $url, 'https://' ) ) {
			return self::DEFAULT_SERVER;
		}

		return untrailingslashit( $url );
	}

	/**
	 * Dry-run is the default. Only an explicit false in wp-config.php turns it off.
	 *
	 * @return bool
	 */
	public function is_dry_run(): bool {
		return ! ( defined( 'RSSUPPORT_DRY_RUN' ) && false === RSSUPPORT_DRY_RUN );
	}

	/**
	 * Whether protection is switched off (emergency exit).
	 *
	 * @return bool
	 */
	public function is_unprotected(): bool {
		return defined( 'RSSUPPORT_UNPROTECTED' ) && true === (bool) RSSUPPORT_UNPROTECTED;
	}

	/**
	 * Trusted public keys. RSSUPPORT_PUBLIC_KEYS (comma separated) overrides the built-in list, for staging.
	 *
	 * @return string[]
	 */
	public function public_keys(): array {
		if ( defined( 'RSSUPPORT_PUBLIC_KEYS' ) && is_string( RSSUPPORT_PUBLIC_KEYS ) && '' !== trim( RSSUPPORT_PUBLIC_KEYS ) ) {
			return array_values( array_filter( array_map( 'trim', explode( ',', RSSUPPORT_PUBLIC_KEYS ) ) ) );
		}

		return TrustedKeys::all();
	}
}
