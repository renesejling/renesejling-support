<?php
/**
 * Reads the hook_extra of the WordPress upgrader. Pure logic.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Updates;

/**
 * In a bulk update the per plugin hooks get "plugin" without "type" (see Plugin_Upgrader::bulk_upgrade).
 */
class HookExtra {

	/**
	 * Plugin basenames in a hook_extra.
	 *
	 * @param mixed $hook_extra Hook extra.
	 * @return string[]
	 */
	public static function plugins( $hook_extra ): array {
		if ( ! is_array( $hook_extra ) || 'plugin' !== ( $hook_extra['type'] ?? 'plugin' ) ) {
			return array();
		}

		$found = array();
		if ( isset( $hook_extra['plugin'] ) ) {
			$found[] = $hook_extra['plugin'];
		}
		if ( isset( $hook_extra['plugins'] ) && is_array( $hook_extra['plugins'] ) ) {
			$found = array_merge( $found, array_values( $hook_extra['plugins'] ) );
		}

		return array_values( array_unique( array_filter( $found, 'is_string' ) ) );
	}

	/**
	 * Did the plugin actually get updated? Without a known old version we cannot tell.
	 *
	 * @param string $from   Version before the update.
	 * @param string $to     Version on disk afterwards.
	 * @param bool   $failed A failure was reported for the plugin.
	 * @return bool
	 */
	public static function updated( string $from, string $to, bool $failed ): bool {
		return ! $failed && '' !== $from && '' !== $to && $to !== $from;
	}
}
