<?php
/**
 * Log of what dry-run would have offered.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Updates;

use RSSupport\Updates\UpdateDecider;

/**
 * Keeps the 20 newest "would have offered" entries in option rssupport_dry_run_log (autoload off).
 */
class DryRunLog {

	const OPTION = 'rssupport_dry_run_log';
	const MAX    = 20;

	/**
	 * Entries, newest first.
	 *
	 * @return array<int, array{time: int, basename: string, version: string}>
	 */
	public function all(): array {
		$stored = get_option( self::OPTION, array() );
		$out    = array();

		foreach ( is_array( $stored ) ? $stored : array() as $entry ) {
			if ( is_array( $entry ) && isset( $entry['time'], $entry['basename'], $entry['version'] ) ) {
				$out[] = array(
					'time'     => (int) $entry['time'],
					'basename' => (string) $entry['basename'],
					'version'  => (string) $entry['version'],
				);
			}
		}

		return $out;
	}

	/**
	 * Records new offers. Does nothing if nothing is new, so no database write happens on every check.
	 *
	 * @param array<string, array{status: string, version: string, reason: string, plugin: array<string, mixed>}> $decisions Decisions.
	 * @return void
	 */
	public function record( array $decisions ): void {
		$entries = $this->all();
		$known   = array();
		foreach ( $entries as $entry ) {
			$known[ $entry['basename'] . '|' . $entry['version'] ] = true;
		}

		$changed = false;
		foreach ( $decisions as $basename => $decision ) {
			if ( UpdateDecider::OFFER !== $decision['status'] || isset( $known[ $basename . '|' . $decision['version'] ] ) ) {
				continue;
			}
			array_unshift(
				$entries,
				array(
					'time'     => time(),
					'basename' => (string) $basename,
					'version'  => $decision['version'],
				)
			);
			$changed = true;
		}

		if ( $changed ) {
			update_option( self::OPTION, array_slice( $entries, 0, self::MAX ), false );
		}
	}
}
