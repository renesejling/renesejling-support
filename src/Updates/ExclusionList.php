<?php
/**
 * Exclusion list parsing. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Updates;

/**
 * Parses one plugin basename per line.
 */
class ExclusionList {

	/**
	 * Parses a textarea value. Invalid lines are dropped, duplicates removed.
	 *
	 * @param string $raw Raw text.
	 * @return string[]
	 */
	public function parse( string $raw ): array {
		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		$out   = array();

		foreach ( false === $lines ? array() : $lines as $line ) {
			$line = trim( $line );
			if ( 1 === preg_match( '#^[a-z0-9-]+/[A-Za-z0-9._-]+\.php$#', $line ) ) {
				$out[ $line ] = $line;
			}
		}

		return array_values( $out );
	}
}
