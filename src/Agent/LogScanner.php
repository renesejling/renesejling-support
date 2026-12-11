<?php
/**
 * Counts recent PHP fatal errors in the tail of a debug log. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

/**
 * Lines look like: [10-Dec-2026 12:00:00 UTC] PHP Fatal error:  message.
 */
class LogScanner {

	/**
	 * Fatal errors in the given tail within the last $window seconds.
	 *
	 * @param string $tail   Last part of the log.
	 * @param int    $now    Current unix time.
	 * @param int    $window Seconds.
	 * @return int
	 */
	public function fatal_count( string $tail, int $now, int $window = 86400 ): int {
		$count = 0;
		if ( 0 < preg_match_all( '/^\[([^\]]+)\] PHP (?:Fatal error|Parse error)/m', $tail, $matches ) ) {
			foreach ( $matches[1] as $stamp ) {
				$time = strtotime( $stamp );
				if ( false !== $time && $now - $time <= $window ) {
					++$count;
				}
			}
		}

		return $count;
	}
}
