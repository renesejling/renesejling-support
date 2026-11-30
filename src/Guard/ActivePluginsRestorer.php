<?php
/**
 * Puts the plugin back into a list of active plugins. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Guard;

/**
 * Handles both option formats: a list of basenames (active_plugins) and basename => timestamp (active_sitewide_plugins).
 */
class ActivePluginsRestorer {

	/**
	 * Re-adds $basename to $new_value if it was in $old_value and has been removed.
	 *
	 * @param mixed  $new_value      New option value.
	 * @param mixed  $old_value      Old option value.
	 * @param string $basename Plugin basename.
	 * @return mixed Corrected value. Unexpected shapes are returned unchanged.
	 */
	public function restore( $new_value, $old_value, string $basename ) {
		if ( ! is_array( $new_value ) || ! is_array( $old_value ) ) {
			return $new_value;
		}

		$was_list   = in_array( $basename, $old_value, true );
		$was_keyed  = array_key_exists( $basename, $old_value );
		$is_list    = in_array( $basename, $new_value, true );
		$is_keyed   = array_key_exists( $basename, $new_value );
		$is_removed = ( $was_list || $was_keyed ) && ! $is_list && ! $is_keyed;

		if ( ! $is_removed ) {
			return $new_value;
		}

		if ( $was_keyed ) {
			$new_value[ $basename ] = $old_value[ $basename ];

			return $new_value;
		}

		$new_value[] = $basename;

		return $new_value;
	}
}
