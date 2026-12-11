<?php
/**
 * Whitelist of fix actions and their input rules. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

/**
 * Only these actions exist. Anything else is rejected with 400.
 */
class FixRules {

	const ACTIONS = array( 'wc_assign_page', 'flush_cache', 'wc_db_update', 'mail_probe' );
	const PAGES   = array( 'shop', 'cart', 'checkout', 'myaccount' );

	/**
	 * Validates a decoded body. Returns an error code or "ok".
	 *
	 * @param mixed $data Decoded JSON.
	 * @return string ok|bad_action|bad_page|bad_page_id|bad_token
	 */
	public function validate( $data ): string {
		if ( ! is_array( $data ) || ! isset( $data['action'] ) || ! is_string( $data['action'] ) || ! in_array( $data['action'], self::ACTIONS, true ) ) {
			return 'bad_action';
		}
		if ( 'mail_probe' === $data['action'] ) {
			return isset( $data['token'] ) && is_string( $data['token'] ) && 1 === preg_match( '/^[a-f0-9]{16}$/', $data['token'] ) ? 'ok' : 'bad_token';
		}
		if ( 'wc_assign_page' !== $data['action'] ) {
			return 'ok';
		}
		if ( ! isset( $data['page'] ) || ! is_string( $data['page'] ) || ! in_array( $data['page'], self::PAGES, true ) ) {
			return 'bad_page';
		}

		return isset( $data['page_id'] ) && is_int( $data['page_id'] ) && $data['page_id'] > 0 ? 'ok' : 'bad_page_id';
	}
}
