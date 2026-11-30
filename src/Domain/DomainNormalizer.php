<?php
/**
 * Domain normalisation. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Domain;

// phpcs:disable WordPress.WP.AlternativeFunctions.parse_url_parse_url

/**
 * Normalises a URL or host. Same rules as the update server.
 */
class DomainNormalizer {

	/**
	 * Lowercase, no protocol, no leading "www.", no default port, no trailing slash. A path is kept.
	 *
	 * @param string $url_or_host URL or host.
	 * @return string Normalised domain, or an empty string if invalid.
	 */
	public function normalize( string $url_or_host ): string {
		$value = strtolower( trim( $url_or_host ) );
		if ( '' === $value ) {
			return '';
		}

		if ( false === strpos( $value, '://' ) ) {
			$value = 'http://' . $value;
		}

		$parts = parse_url( $value );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return '';
		}
		if ( ! isset( $parts['scheme'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) ) {
			return '';
		}

		$host = $parts['host'];
		if ( 0 === strpos( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		if ( 1 !== preg_match( '/^[a-z0-9]([a-z0-9.\\-]*[a-z0-9])?$/', $host ) ) {
			return '';
		}

		$result = $host;
		if ( isset( $parts['port'] ) && ! in_array( (int) $parts['port'], array( 80, 443 ), true ) ) {
			$result .= ':' . (int) $parts['port'];
		}
		if ( isset( $parts['path'] ) ) {
			$path = rtrim( $parts['path'], '/' );
			if ( '' !== $path ) {
				$result .= $path;
			}
		}

		return $result;
	}
}
