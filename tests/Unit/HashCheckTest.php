<?php
/**
 * HashCheck tests.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Updates\HashCheck;

// phpcs:disable WordPress.WP.AlternativeFunctions

/**
 * Hash (sha256) verification tests.
 */
class HashCheckTest extends TestCase {

	/**
	 * Temp file.
	 *
	 * @var string
	 */
	private $file;

	/**
	 * Setup.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->file = (string) tempnam( sys_get_temp_dir(), 'rss' );
		file_put_contents( $this->file, 'package-bytes' );
	}

	/**
	 * Teardown.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		if ( is_file( $this->file ) ) {
			unlink( $this->file );
		}
	}

	/**
	 * Match is accepted, case does not matter.
	 *
	 * @return void
	 */
	public function test_match_is_accepted() {
		$hash = hash( 'sha256', 'package-bytes' );

		$this->assertTrue( ( new HashCheck() )->matches( $this->file, $hash ) );
		$this->assertTrue( ( new HashCheck() )->matches( $this->file, strtoupper( $hash ) ) );
	}

	/**
	 * Mismatch is rejected.
	 *
	 * @return void
	 */
	public function test_mismatch_is_rejected() {
		$this->assertFalse( ( new HashCheck() )->matches( $this->file, hash( 'sha256', 'other' ) ) );

		file_put_contents( $this->file, 'package-bytes!' );
		$this->assertFalse( ( new HashCheck() )->matches( $this->file, hash( 'sha256', 'package-bytes' ) ) );
	}

	/**
	 * Empty or malformed expected value and missing file are rejected.
	 *
	 * @return void
	 */
	public function test_invalid_input_is_rejected() {
		$check = new HashCheck();

		$this->assertFalse( $check->matches( $this->file, '' ) );
		$this->assertFalse( $check->matches( $this->file, 'abc' ) );
		$this->assertFalse( $check->matches( $this->file, str_repeat( 'g', 64 ) ) );
		$this->assertFalse( $check->matches( '/nonexistent/file.zip', hash( 'sha256', 'package-bytes' ) ) );
	}
}
