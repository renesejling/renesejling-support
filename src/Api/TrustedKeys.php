<?php
/**
 * Trusted public keys for manifest signatures.
 *
 * @package RSSupport
 */

namespace RSSupport\Api;

/**
 * Public keys are not secret. The list makes key rotation possible: add the new key, ship, then remove the old one.
 */
class TrustedKeys {

	/**
	 * Base64 ed25519 public keys of the update server.
	 *
	 * @return string[]
	 */
	public static function all(): array {
		return array(
			'P0mLllNthuZuFIf3GspyV5yugpe6lQj/QQCglWEqr4g=',
		);
	}
}
