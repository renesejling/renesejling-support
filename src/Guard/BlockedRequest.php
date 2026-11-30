<?php
/**
 * Decides whether a plugins.php request targets a given plugin for deactivation or deletion. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Guard;

/**
 * Matches the single and bulk deactivate/delete actions of wp-admin/plugins.php.
 */
class BlockedRequest {

	const SINGLE_ACTIONS = array( 'deactivate' );

	const BULK_ACTIONS = array( 'deactivate-selected', 'delete-selected' );

	/**
	 * Whether the request would deactivate or delete $basename.
	 *
	 * @param string[] $actions  Values of "action" and "action2" (empty and "-1" are ignored).
	 * @param string   $plugin   Value of "plugin" (single action).
	 * @param mixed    $checked  Value of "checked" (bulk actions).
	 * @param string   $basename Plugin basename to protect.
	 * @return bool
	 */
	public function targets( array $actions, string $plugin, $checked, string $basename ): bool {
		$checked = is_array( $checked ) ? array_filter( $checked, 'is_string' ) : array();

		foreach ( $actions as $action ) {
			if ( in_array( $action, self::SINGLE_ACTIONS, true ) && trim( $plugin ) === $basename ) {
				return true;
			}
			if ( in_array( $action, self::BULK_ACTIONS, true ) && in_array( $basename, array_map( 'trim', $checked ), true ) ) {
				return true;
			}
		}

		return false;
	}
}
