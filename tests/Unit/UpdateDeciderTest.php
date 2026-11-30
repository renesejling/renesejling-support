<?php
/**
 * UpdateDecider tests.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Updates\UpdateDecider;

/**
 * Version and requirement checks.
 */
class UpdateDeciderTest extends TestCase {

	/**
	 * Decides for one plugin.
	 *
	 * @param array<string, string> $plugin    Manifest plugin fields.
	 * @param string                $installed Installed version, or empty for not installed.
	 * @param string[]              $excluded  Excluded basenames.
	 * @param string                $php       PHP.
	 * @param string                $wp        WP.
	 * @return array<string, mixed>
	 */
	private function decide( array $plugin, string $installed, array $excluded = array(), string $php = '8.2.0', string $wp = '6.8' ): array {
		$plugin = array_merge( array( 'basename' => 'a/a.php' ), $plugin );
		$have   = '' === $installed ? array() : array( 'a/a.php' => $installed );
		$result = ( new UpdateDecider() )->decide( array( 'a' => $plugin ), $have, $excluded, $php, $wp );

		return $result['a/a.php'];
	}

	/**
	 * Versions are compared as versions, not strings.
	 *
	 * @return void
	 */
	public function test_version_comparison() {
		$this->assertSame( 'offer', $this->decide( array( 'version' => '8.10.0' ), '8.9.0' )['status'] );
		$this->assertSame( 'up_to_date', $this->decide( array( 'version' => '8.9.0' ), '8.9.0' )['status'] );
		$this->assertSame( 'up_to_date', $this->decide( array( 'version' => '8.9.0' ), '8.10.0' )['status'] );
	}

	/**
	 * Requires PHP and Requires at least.
	 *
	 * @return void
	 */
	public function test_requirements() {
		$plugin = array(
			'version'      => '2.0',
			'requires_php' => '8.1',
			'requires'     => '6.7',
		);

		$this->assertSame( 'offer', $this->decide( $plugin, '1.0' )['status'] );

		$low_php = $this->decide( $plugin, '1.0', array(), '7.4.33' );
		$this->assertSame( 'requirements', $low_php['status'] );
		$this->assertSame( 'PHP 8.1', $low_php['reason'] );

		$low_wp = $this->decide( $plugin, '1.0', array(), '8.2.0', '6.6' );
		$this->assertSame( 'requirements', $low_wp['status'] );
		$this->assertSame( 'WordPress 6.7', $low_wp['reason'] );
	}

	/**
	 * Empty requirements never block.
	 *
	 * @return void
	 */
	public function test_empty_requirements_are_ignored() {
		$plugin = array(
			'version'      => '2.0',
			'requires_php' => '',
			'requires'     => '',
		);

		$this->assertSame( 'offer', $this->decide( $plugin, '1.0', array(), '5.6', '4.0' )['status'] );
	}

	/**
	 * Excluded and not installed.
	 *
	 * @return void
	 */
	public function test_excluded_and_not_installed() {
		$this->assertSame( 'excluded', $this->decide( array( 'version' => '2.0' ), '1.0', array( 'a/a.php' ) )['status'] );
		$this->assertSame( 'not_installed', $this->decide( array( 'version' => '2.0' ), '' )['status'] );
	}

	/**
	 * Entries without basename or version are skipped.
	 *
	 * @return void
	 */
	public function test_invalid_entries_are_skipped() {
		$result = ( new UpdateDecider() )->decide(
			array(
				'x' => array( 'version' => '1.0' ),
				'y' => array( 'basename' => 'y/y.php' ),
				'z' => 'string',
			),
			array(),
			array(),
			'8.2',
			'6.8'
		);

		$this->assertSame( array(), $result );
	}
}
