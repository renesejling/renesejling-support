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

	/**
	 * Newest fatal error within the window, or null.
	 *
	 * @param string $tail   Last part of the log.
	 * @param int    $now    Current unix time.
	 * @param int    $window Seconds.
	 * @return array{at:int,message:string}|null
	 */
	public function last_fatal( string $tail, int $now, int $window = 86400 ): ?array {
		$last = null;
		if ( 0 < preg_match_all( '/^\[([^\]]+)\] PHP (?:Fatal error|Parse error):?[ \t]*([^\r\n]*)/m', $tail, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $m ) {
				$time = strtotime( $m[1] );
				if ( false !== $time && $now - $time <= $window && ( null === $last || $time >= $last['at'] ) ) {
					$last = array(
						'at'      => $time,
						'message' => substr( trim( $m[2] ), 0, 160 ),
					);
				}
			}
		}

		return $last;
	}
}
