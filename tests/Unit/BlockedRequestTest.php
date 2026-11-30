<?php
/**
 * BlockedRequest tests.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Guard\BlockedRequest;

/**
 * Tests for the plugins.php request matcher.
 */
class BlockedRequestTest extends TestCase {

	const OWN = 'renesejling-support/renesejling-support.php';

	/**
	 * Single deactivate of our plugin is matched.
	 *
	 * @return void
	 */
	public function test_single_deactivate_matches() {
		$this->assertTrue( ( new BlockedRequest() )->targets( array( 'deactivate', '' ), self::OWN, null, self::OWN ) );
	}

	/**
	 * Single deactivate of another plugin is not matched.
	 *
	 * @return void
	 */
	public function test_other_plugin_does_not_match() {
		$this->assertFalse( ( new BlockedRequest() )->targets( array( 'deactivate' ), 'akismet/akismet.php', null, self::OWN ) );
	}

	/**
	 * Bulk deactivate and delete are matched from either action field.
	 *
	 * @return void
	 */
	public function test_bulk_actions_match() {
		$checked = array( 'akismet/akismet.php', self::OWN );
		$matcher = new BlockedRequest();

		$this->assertTrue( $matcher->targets( array( '-1', 'delete-selected' ), '', $checked, self::OWN ) );
		$this->assertTrue( $matcher->targets( array( 'deactivate-selected' ), '', $checked, self::OWN ) );
		$this->assertFalse( $matcher->targets( array( 'delete-selected' ), '', array( 'akismet/akismet.php' ), self::OWN ) );
	}

	/**
	 * Harmless actions and malformed input are not matched.
	 *
	 * @return void
	 */
	public function test_harmless_and_malformed_input() {
		$matcher = new BlockedRequest();

		$this->assertFalse( $matcher->targets( array( 'activate' ), self::OWN, array( self::OWN ), self::OWN ) );
		$this->assertFalse( $matcher->targets( array( 'delete-selected' ), '', 'not-an-array', self::OWN ) );
		$this->assertFalse( $matcher->targets( array( 'delete-selected' ), '', array( array( self::OWN ), 5 ), self::OWN ) );
		$this->assertFalse( $matcher->targets( array(), self::OWN, array( self::OWN ), self::OWN ) );
	}
}
