<?php
/**
 * Tests for SecurityWatch.
 *
 * @package RSSupport
 */

use PHPUnit\Framework\TestCase;
use RSSupport\Agent\SecurityWatch;

/**
 * Security event log.
 */
class AgentSecurityWatchTest extends TestCase {

	/**
	 * Test.
	 */
	public function test_privileged_capabilities(): void {
		$this->assertTrue( SecurityWatch::is_privileged( array( 'read', 'manage_woocommerce' ) ) );
		$this->assertFalse( SecurityWatch::is_privileged( array( 'read' ) ) );
	}

	/**
	 * Test.
	 */
	public function test_window_and_cap(): void {
		$now    = 1000000;
		$events = array(
			array(
				't'    => $now - 90000,
				'type' => 'signup',
			),
			array(
				't'    => 'x',
				'type' => 'signup',
			),
		);
		$this->assertCount( 1, SecurityWatch::add( $events, array( 'type' => 'signup' ), $now ) );
		$list = array();
		for ( $i = 0; $i < 60; $i++ ) {
			$list = SecurityWatch::add( $list, array( 'type' => 'signup' ), $now );
		}
		$this->assertCount( SecurityWatch::MAX, $list );
	}

	/**
	 * Test.
	 */
	public function test_signup_burst_in_same_hour(): void {
		$now  = 3600 * 500 + 100;
		$list = array();
		for ( $i = 0; $i < 20; $i++ ) {
			$list = SecurityWatch::add( $list, array( 'type' => 'signup' ), $now );
		}
		$this->assertSame( 20, SecurityWatch::summary( $list, $now )['signups_1h_max'] );
	}

	/**
	 * Test.
	 */
	public function test_recent_has_no_personal_data(): void {
		$now  = 1000000;
		$list = SecurityWatch::add(
			array(),
			array(
				'type'  => 'escalation',
				'user'  => 7,
				'role'  => 'administrator',
				'old'   => 'subscriber',
				'email' => 'a@b.dk',
			),
			$now
		);
		$sum  = SecurityWatch::summary( $list, $now );
		$this->assertSame( 1, $sum['escalations_24h'] );
		$this->assertSame( array( 'user', 'role', 'old' ), array_keys( $sum['recent'][0] ) );
	}
}
