<?php
/**
 * Hash check (sha256) of downloaded packages. No WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Updates;

/**
 * Fails closed: anything but an exact match is a mismatch.
 */
class HashCheck {

	/**
	 * Whether the file's sha256 equals the expected value.
	 *
	 * @param string $file     File path.
	 * @param string $expected Expected sha256 (64 hex characters).
	 * @return bool
	 */
	public function matches( string $file, string $expected ): bool {
		if ( 1 !== preg_match( '/^[0-9a-fA-F]{64}$/', $expected ) || ! is_file( $file ) ) {
			return false;
		}

		$actual = hash_file( 'sha256', $file );

		return false !== $actual && hash_equals( strtolower( $expected ), $actual );
	}
}
