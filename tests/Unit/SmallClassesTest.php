<?php
/**
 * Tests for ExclusionList, OwnerPolicy, DomainNormalizer and ReportBuilder.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Domain\DomainNormalizer;
use RSSupport\Owner\OwnerPolicy;
use RSSupport\Report\ReportBuilder;
use RSSupport\Updates\ExclusionList;

// phpcs:disable WordPress.WP.AlternativeFunctions.json_encode_json_encode

/**
 * Small pure classes.
 */
class SmallClassesTest extends TestCase {

	/**
	 * Valid lines are kept, invalid dropped, duplicates removed.
	 *
	 * @return void
	 */
	public function test_exclusion_list() {
		$raw = "a/a.php\r\n  b/main-file.php  \nbad line\n../x/x.php\na/a.php\nnoslash.php\n\nfoo/bar.txt";

		$this->assertSame( array( 'a/a.php', 'b/main-file.php' ), ( new ExclusionList() )->parse( $raw ) );
		$this->assertSame( array(), ( new ExclusionList() )->parse( '' ) );
	}

	/**
	 * Only the exact e-mail is the owner.
	 *
	 * @return void
	 */
	public function test_owner_policy() {
		$policy = new OwnerPolicy();

		$this->assertTrue( $policy->matches_email( 'mig@renesejling.dk' ) );
		$this->assertTrue( $policy->matches_email( '  MIG@Renesejling.DK ' ) );
		$this->assertFalse( $policy->matches_email( 'mig@renesejling.dk.evil.com' ) );
		$this->assertFalse( $policy->matches_email( 'xmig@renesejling.dk' ) );
		$this->assertFalse( $policy->matches_email( 'mig+1@renesejling.dk' ) );
		$this->assertFalse( $policy->matches_email( 'renesejling' ) );
		$this->assertFalse( $policy->matches_email( '' ) );
	}

	/**
	 * Domain normalisation matches the server.
	 *
	 * @return void
	 */
	public function test_domain_normalizer() {
		$n = new DomainNormalizer();

		$this->assertSame( 'ex.dk', $n->normalize( 'https://www.Ex.dk/' ) );
		$this->assertSame( 'ex.dk', $n->normalize( 'http://ex.dk:443' ) );
		$this->assertSame( 'ex.dk/shop', $n->normalize( 'ex.dk/shop/' ) );
		$this->assertSame( 'wwwex.dk', $n->normalize( 'wwwex.dk' ) );
		$this->assertSame( '', $n->normalize( '' ) );
		$this->assertSame( '', $n->normalize( 'javascript:alert(1)' ) );
	}

	/**
	 * A valid report has all fields.
	 *
	 * @return void
	 */
	public function test_report_builder_valid() {
		$json = ( new ReportBuilder() )->build( 'update_ok', 'a/a.php', '1.0', '1.1', 'rene' );
		$data = json_decode( $json, true );

		$this->assertSame( 'update_ok', $data['type'] );
		$this->assertSame( '1.1', $data['to'] );
		$this->assertSame( '', $data['message'] );
	}

	/**
	 * Strings are cleaned and truncated, the body stays under 8 KB, bad types give an empty string.
	 *
	 * @return void
	 */
	public function test_report_builder_limits() {
		$builder = new ReportBuilder();
		$json    = $builder->build( 'update_failed', 'a/a.php', '1', '2', '<b>x</b>', "<script>x</script>Boom\x07" . str_repeat( 'y', 5000 ) );
		$data    = json_decode( $json, true );

		$this->assertLessThan( 8192, strlen( $json ) );
		$this->assertLessThanOrEqual( 1000, mb_strlen( $data['message'] ) );
		$this->assertStringNotContainsString( '<', $data['message'] );
		$this->assertStringNotContainsString( "\x07", $data['message'] );
		$this->assertSame( 'x', $data['user'] );
		$this->assertSame( '', $builder->build( 'hack', 'a/a.php' ) );
	}
}
