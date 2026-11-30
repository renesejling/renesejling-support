<?php
/**
 * Plugin state stored in one option (autoload off).
 *
 * @package RSSupport
 */

namespace RSSupport;

/**
 * Holds last_generated (rollback protection), fetch result and the sha256 map of verified packages.
 */
class State {

	const OPTION = 'rssupport_state';

	/**
	 * Whole state with defaults.
	 *
	 * @return array{last_generated: string, last_fetch: int, last_ok: int, last_result: string, packages: array<string, string>}
	 */
	public function all(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		return array(
			'last_generated' => isset( $stored['last_generated'] ) && is_string( $stored['last_generated'] ) ? $stored['last_generated'] : '',
			'last_fetch'     => isset( $stored['last_fetch'] ) ? (int) $stored['last_fetch'] : 0,
			'last_ok'        => isset( $stored['last_ok'] ) ? (int) $stored['last_ok'] : 0,
			'last_result'    => isset( $stored['last_result'] ) && is_string( $stored['last_result'] ) ? $stored['last_result'] : '',
			'packages'       => isset( $stored['packages'] ) && is_array( $stored['packages'] ) ? $stored['packages'] : array(),
		);
	}

	/**
	 * Merges values into the state.
	 *
	 * @param array<string, mixed> $values Values.
	 * @return void
	 */
	public function update( array $values ): void {
		update_option( self::OPTION, array_merge( $this->all(), $values ), false );
	}
}
