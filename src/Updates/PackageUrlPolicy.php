<?php
/**
 * Package URL policy. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Updates;

// phpcs:disable WordPress.WP.AlternativeFunctions.parse_url_parse_url

/**
 * Only URLs on the update server itself (HTTPS, same host) are allowed.
 */
class PackageUrlPolicy {

	/**
	 * Whether a package URL may be used and may receive the Bearer header.
	 *
	 * @param string $url        Package URL from the manifest.
	 * @param string $server_url Update server URL.
	 * @return bool
	 */
	public function is_allowed( string $url, string $server_url ): bool {
		if ( 1 === preg_match( '/[\\x00-\\x20\\x7F\\\\]/', $url ) ) {
			return false;
		}

		$target = parse_url( $url );
		$server = parse_url( $server_url );
		if ( ! is_array( $target ) || ! is_array( $server ) || empty( $target['host'] ) || empty( $server['host'] ) ) {
			return false;
		}

		if ( ! isset( $target['scheme'] ) || 'https' !== strtolower( $target['scheme'] ) ) {
			return false;
		}
		if ( isset( $target['user'] ) || isset( $target['pass'] ) ) {
			return false;
		}
		if ( isset( $target['port'] ) && 443 !== (int) $target['port'] ) {
			return false;
		}

		return strtolower( $target['host'] ) === strtolower( $server['host'] );
	}
}
