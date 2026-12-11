<?php
/**
 * Tests for version diff.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Agent\VersionDiff;

// phpcs:disable Squiz.Commenting

class AgentVersionDiffTest extends TestCase {

	public function test_only_changed_existing_plugins(): void {
		$before = array(
			'a' => '1.0',
			'b' => '2.0',
		);
		$after  = array(
			'a' => '1.1',
			'b' => '2.0',
			'c' => '3.0',
		);

		$this->assertSame(
			array(
				array(
					'slug' => 'a',
					'from' => '1.0',
					'to'   => '1.1',
				),
			),
			( new VersionDiff() )->changed( $before, $after )
		);
		$this->assertSame( array(), ( new VersionDiff() )->changed( array(), $after ) );
	}
}
