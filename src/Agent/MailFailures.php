<?php
/**
 * Counts failed wp_mail() calls in the last 24 hours. Stores timestamps only: no addresses, subjects or content.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

/**
 * Failed mail counter.
 */
class MailFailures {

	const OPTION = 'rssupport_mail_failures';
	const WINDOW = 86400;
	const MAX    = 50;

	/**
	 * Hook into wp_mail_failed.
	 */
	public function register(): void {
		add_action( 'wp_mail_failed', array( $this, 'record' ) );
	}

	/**
	 * Store one failure timestamp.
	 */
	public function record(): void {
		update_option( self::OPTION, self::add( (array) get_option( self::OPTION, array() ), time() ), false );
	}

	/**
	 * Failures in the last 24 hours.
	 */
	public function count_24h(): int {
		return self::count( (array) get_option( self::OPTION, array() ), time() );
	}

	/**
	 * Add a timestamp, drop old ones and cap the list.
	 *
	 * @param array<int,mixed> $times Existing timestamps.
	 * @param int              $now   Current time.
	 * @return int[]
	 */
	public static function add( array $times, int $now ): array {
		$times   = self::recent( $times, $now );
		$times[] = $now;
		return array_slice( $times, -self::MAX );
	}

	/**
	 * Count timestamps inside the window.
	 *
	 * @param array<int,mixed> $times Timestamps.
	 * @param int              $now   Current time.
	 */
	public static function count( array $times, int $now ): int {
		return count( self::recent( $times, $now ) );
	}

	/**
	 * Timestamps inside the window.
	 *
	 * @param array<int,mixed> $times Timestamps.
	 * @param int              $now   Current time.
	 * @return int[]
	 */
	private static function recent( array $times, int $now ): array {
		$out = array();
		foreach ( $times as $t ) {
			if ( is_numeric( $t ) && (int) $t > $now - self::WINDOW && (int) $t <= $now ) {
				$out[] = (int) $t;
			}
		}
		return $out;
	}
}
