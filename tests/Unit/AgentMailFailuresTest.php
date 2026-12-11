<?php
/**
 * Tests for MailFailures.
 *
 * @package RSSupport
 */

use PHPUnit\Framework\TestCase;
use RSSupport\Agent\MailFailures;

/**
 * Mail failure counter.
 */
class AgentMailFailuresTest extends TestCase {

	/**
	 * Test.
	 */
	public function test_old_and_invalid_entries_are_ignored(): void {
		$now = 1000000;
		$this->assertSame( 1, MailFailures::count( array( $now - 10, $now - 90000, 'x', $now + 500 ), $now ) );
	}

	/**
	 * Test.
	 */
	public function test_add_drops_old_and_caps_list(): void {
		$now   = 1000000;
		$times = array();
		for ( $i = 0; $i < 60; $i++ ) {
			$times = MailFailures::add( $times, $now - 100 + $i );
		}
		$this->assertCount( MailFailures::MAX, $times );
		$this->assertSame( array( $now ), MailFailures::add( array( $now - 100000 ), $now ) );
	}
}
