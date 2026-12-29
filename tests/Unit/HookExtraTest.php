<?php
/**
 * Tests for HookExtra.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Modules\Updates\HookExtra;

/**
 * HookExtra.
 */
class HookExtraTest extends TestCase {

	/**
	 * Bulk items carry no type.
	 */
	public function test_bulk_item_without_type_is_a_plugin(): void {
		$this->assertSame(
			array( 'a/a.php' ),
			HookExtra::plugins(
				array(
					'plugin'      => 'a/a.php',
					'temp_backup' => array(),
				)
			)
		);
	}

	/**
	 * Single and bulk completion.
	 */
	public function test_single_and_bulk_complete(): void {
		$this->assertSame(
			array( 'a/a.php' ),
			HookExtra::plugins(
				array(
					'type'   => 'plugin',
					'plugin' => 'a/a.php',
				)
			)
		);
		$this->assertSame(
			array( 'a/a.php', 'b/b.php' ),
			HookExtra::plugins(
				array(
					'type'    => 'plugin',
					'plugins' => array( 'a/a.php', 'b/b.php' ),
				)
			)
		);
	}

	/**
	 * Other data.
	 */
	public function test_themes_and_invalid_data_are_ignored(): void {
		$this->assertSame(
			array(),
			HookExtra::plugins(
				array(
					'type'   => 'theme',
					'plugin' => 'a/a.php',
				)
			)
		);
		$this->assertSame( array(), HookExtra::plugins( array( 'theme' => 'x' ) ) );
		$this->assertSame( array(), HookExtra::plugins( null ) );
	}

	/**
	 * Real changes only.
	 */
	public function test_only_a_real_version_change_counts(): void {
		$this->assertTrue( HookExtra::updated( '1.0', '1.1', false ) );
		$this->assertFalse( HookExtra::updated( '', '1.0', false ), 'download failed before the old version was read' );
		$this->assertFalse( HookExtra::updated( '1.0', '1.0', false ) );
		$this->assertFalse( HookExtra::updated( '1.0', '1.1', true ) );
	}
}
