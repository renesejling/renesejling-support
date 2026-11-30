<?php
/**
 * Global helper functions.
 *
 * @package RSSupport
 */

use RSSupport\Owner\OwnerPolicy;

if ( ! function_exists( 'rssupport_is_owner' ) ) {
	/**
	 * Whether the current user is the owner: e-mail exactly mig@renesejling.dk and manage_options.
	 * The username is never used (see docs/decisions.md).
	 *
	 * @return bool
	 */
	function rssupport_is_owner(): bool {
		if ( ! function_exists( 'wp_get_current_user' ) ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return false;
		}

		return ( new OwnerPolicy() )->matches_email( (string) $user->user_email ) && user_can( $user, 'manage_options' );
	}
}
