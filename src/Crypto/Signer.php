<?php
/**
 * Ed25519 signature verification. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Crypto;

// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

/**
 * Verifies a detached signature against a list of trusted public keys.
 */
class Signer {

	/**
	 * Verifies a signature against any key in the list (supports key rotation). Never throws.
	 *
	 * @param string   $body        Raw body.
	 * @param string   $sig_b64     Base64 signature.
	 * @param string[] $public_keys Base64 public keys.
	 * @return bool
	 */
	public function verify( string $body, string $sig_b64, array $public_keys ): bool {
		$sig = base64_decode( $sig_b64, true );
		if ( false === $sig || SODIUM_CRYPTO_SIGN_BYTES !== strlen( $sig ) ) {
			return false;
		}

		foreach ( $public_keys as $public_b64 ) {
			if ( ! is_string( $public_b64 ) ) {
				continue;
			}
			$public = base64_decode( trim( $public_b64 ), true );
			if ( false === $public || SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES !== strlen( $public ) ) {
				continue;
			}
			if ( sodium_crypto_sign_verify_detached( $sig, $body, $public ) ) {
				return true;
			}
		}

		return false;
	}
}
