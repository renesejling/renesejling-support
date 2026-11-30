<?php
/**
 * Smoke test: plugin header contains the required fields.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Plugin header test.
 */
class HeaderTest extends TestCase {

	/**
	 * Header fields required by PLAN.md section 2a.
	 *
	 * @return void
	 */
	public function test_header_has_required_fields() {
		$header = file_get_contents( dirname( __DIR__, 2 ) . '/renesejling-support.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		$this->assertStringContainsString( 'Plugin Name:       ReneSejling.dk Support & Opdateringer', $header );
		$this->assertStringContainsString( 'Update URI:        https://updates.renesejling.dk', $header );
		$this->assertStringContainsString( 'Text Domain:       renesejling-support', $header );
		$this->assertStringContainsString( 'Requires PHP:      7.4', $header );
		$this->assertStringContainsString( 'Requires at least: 6.6', $header );
	}
}
