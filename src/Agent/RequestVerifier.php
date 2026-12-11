<?php
/**
 * Verifies drift-to-site requests signed with the update server's ed25519 key. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

/**
 * Signed string: "rs-agent-v1\n key_id \n timestamp \n nonce \n METHOD \n path \n sha256_hex(body) \n home domain".
 * Path is the REST route as WordPress reports it (for example /rssupport/v1/fix), so permalinks do not matter.
 */
class RequestVerifier {

	const MAX_SKEW = 300;

	/**
	 * Short id of a public key. Drift and the client derive it the same way, so no extra config is needed.
	 *
	 * @param string $public_b64 Base64 public key.
	 * @return string
	 */
	public static function key_id( string $public_b64 ): string {
		return substr( hash( 'sha256', trim( $public_b64 ) ), 0, 8 );
	}

	/**
	 * Builds the string that is signed.
	 *
	 * @param string $key_id    Key id.
	 * @param string $timestamp Unix time as sent.
	 * @param string $nonce     Nonce as sent.
	 * @param string $method    HTTP method.
	 * @param string $path      REST route.
	 * @param string $body      Raw body.
	 * @param string $domain    Normalised home domain of this site.
	 * @return string
	 */
	public static function message( string $key_id, string $timestamp, string $nonce, string $method, string $path, string $body, string $domain ): string {
		return implode( "\n", array( 'rs-agent-v1', $key_id, $timestamp, $nonce, strtoupper( $method ), $path, hash( 'sha256', $body ), $domain ) );
	}

	/**
	 * Verifies a request. Returns "ok" or an error code. Never throws.
	 *
	 * @param array<string, string> $h      Headers: key_id, timestamp, nonce, signature.
	 * @param string                $method HTTP method.
	 * @param string                $path   REST route.
	 * @param string                $body   Raw body.
	 * @param string                $domain Normalised own domain.
	 * @param int                   $now    Current unix time.
	 * @param array<string, string> $keys   Key id => base64 public key.
	 * @return string ok|missing|unknown_key|bad_timestamp|skew|bad_nonce|bad_signature
	 */
	public function verify( array $h, string $method, string $path, string $body, string $domain, int $now, array $keys ): string {
		foreach ( array( 'key_id', 'timestamp', 'nonce', 'signature' ) as $name ) {
			if ( empty( $h[ $name ] ) || ! is_string( $h[ $name ] ) ) {
				return 'missing';
			}
		}
		if ( ! isset( $keys[ $h['key_id'] ] ) ) {
			return 'unknown_key';
		}
		if ( 1 !== preg_match( '/^\d{1,12}$/', $h['timestamp'] ) ) {
			return 'bad_timestamp';
		}
		if ( abs( $now - (int) $h['timestamp'] ) > self::MAX_SKEW ) {
			return 'skew';
		}
		if ( 1 !== preg_match( '/^[A-Za-z0-9_-]{16,64}$/', $h['nonce'] ) ) {
			return 'bad_nonce';
		}

		$sig    = base64_decode( $h['signature'], true );
		$public = base64_decode( trim( $keys[ $h['key_id'] ] ), true );
		if ( false === $sig || false === $public || SODIUM_CRYPTO_SIGN_BYTES !== strlen( $sig ) || SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES !== strlen( $public ) ) {
			return 'bad_signature';
		}

		$text = self::message( $h['key_id'], $h['timestamp'], $h['nonce'], $method, $path, $body, $domain );

		return sodium_crypto_sign_verify_detached( $sig, $text, $public ) ? 'ok' : 'bad_signature';
	}
}
