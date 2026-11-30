<?php
/**
 * ActivePluginsRestorer tests.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Guard\ActivePluginsRestorer;

/**
 * Restoring the plugin into the active plugins option.
 */
class ActivePluginsRestorerTest extends TestCase {

	const ME = 'renesejling-support/renesejling-support.php';

	/**
	 * A removed plugin is put back in a plain list.
	 *
	 * @return void
	 */
	public function test_restores_into_list() {
		$result = ( new ActivePluginsRestorer() )->restore( array( 'a/a.php' ), array( 'a/a.php', self::ME ), self::ME );

		$this->assertContains( self::ME, $result );
		$this->assertContains( 'a/a.php', $result );
	}

	/**
	 * A removed plugin is put back in a sitewide map with its timestamp.
	 *
	 * @return void
	 */
	public function test_restores_into_sitewide_map() {
		$result = ( new ActivePluginsRestorer() )->restore(
			array( 'a/a.php' => 1 ),
			array(
				'a/a.php' => 1,
				self::ME  => 123,
			),
			self::ME
		);

		$this->assertSame( 123, $result[ self::ME ] );
	}

	/**
	 * Nothing changes if the plugin is still there, was never there, or the shape is unexpected.
	 *
	 * @return void
	 */
	public function test_leaves_other_values_unchanged() {
		$restorer = new ActivePluginsRestorer();

		$this->assertSame( array( self::ME ), $restorer->restore( array( self::ME ), array( self::ME ), self::ME ) );
		$this->assertSame( array( 'a/a.php' ), $restorer->restore( array( 'a/a.php' ), array( 'a/a.php' ), self::ME ) );
		$this->assertSame( 'x', $restorer->restore( 'x', array( self::ME ), self::ME ) );
		$this->assertFalse( $restorer->restore( false, false, self::ME ) );
	}
}
