<?php
/**
 * Stored list of plugins excluded from the update server.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Updates;

use RSSupport\Updates\ExclusionList;

/**
 * Reads and writes option rssupport_excluded_plugins (list of basenames, autoload off).
 */
class ExclusionStore {

	const OPTION = 'rssupport_excluded_plugins';

	/**
	 * Excluded basenames.
	 *
	 * @return string[]
	 */
	public function get(): array {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return array();
		}

		return ( new ExclusionList() )->parse( implode( "\n", array_filter( $stored, 'is_string' ) ) );
	}

	/**
	 * Saves a textarea value. Invalid lines are dropped.
	 *
	 * @param string $raw Raw text, one basename per line.
	 * @return void
	 */
	public function save( string $raw ): void {
		update_option( self::OPTION, ( new ExclusionList() )->parse( $raw ), false );
	}
}
