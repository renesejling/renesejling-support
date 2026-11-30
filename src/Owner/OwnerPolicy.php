<?php
/**
 * Owner e-mail check. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Owner;

/**
 * The owner is identified by e-mail only (see docs/decisions.md). The username is never used.
 */
class OwnerPolicy {

	const OWNER_EMAIL = 'mig@renesejling.dk';

	/**
	 * Whether an e-mail is exactly the owner's, ignoring case and surrounding whitespace.
	 *
	 * @param string $email E-mail address.
	 * @return bool
	 */
	public function matches_email( string $email ): bool {
		return self::OWNER_EMAIL === strtolower( trim( $email ) );
	}
}
