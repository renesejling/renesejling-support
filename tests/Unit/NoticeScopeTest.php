<?php
/**
 * NoticeScope tests.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Modules\Notices\NoticeScope;

/**
 * Only delivered plugins are in scope.
 */
class NoticeScopeTest extends TestCase {

	/**
	 * Excluded and not-installed plugins keep their vendor notices.
	 *
	 * @return void
	 */
	public function test_only_delivered_plugins_are_in_scope(): void {
		$decisions = array(
			'a/a.php' => array( 'status' => 'offer' ),
			'b/b.php' => array( 'status' => 'up_to_date' ),
			'c/c.php' => array( 'status' => 'requirements' ),
			'd/d.php' => array( 'status' => 'excluded' ),
			'e/e.php' => array( 'status' => 'not_installed' ),
		);

		$this->assertSame( array( 'a/a.php', 'b/b.php', 'c/c.php' ), ( new NoticeScope() )->basenames( $decisions ) );
	}

	/**
	 * Broken input gives an empty scope.
	 *
	 * @return void
	 */
	public function test_broken_input_is_ignored(): void {
		$this->assertSame( array(), ( new NoticeScope() )->basenames( array() ) );
		$this->assertSame( array(), ( new NoticeScope() )->basenames( array( 'a/a.php' => array() ) ) );
	}
}
