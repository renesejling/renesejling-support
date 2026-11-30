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
	 * Re-adds $basename to $new if it was in $old and has been removed.
	 *
	 * @param mixed  $new      New option value.
	 * @param mixed  $old      Old option value.
	 * @param string $basename Plugin basename.
	 * @return mixed Corrected value. Unexpected shapes are returned unchanged.
	 */
	public function restore( $new, $old, string $basename ) {
		if ( ! is_array( $new ) || ! is_array( $old ) ) {
			return $new;
		}

		$was_list   = in_array( $basename, $old, true );
		$was_keyed  = array_key_exists( $basename, $old );
		$is_list    = in_array( $basename, $new, true );
		$is_keyed   = array_key_exists( $basename, $new );
		$is_removed = ( $was_list || $was_keyed ) && ! $is_list && ! $is_keyed;

		if ( ! $is_removed ) {
			return $new;
		}

		if ( $was_keyed ) {
			$new[ $basename ] = $old[ $basename ];

			return $new;
		}

		$new[] = $basename;

		return $new;
	}
}
