<?php
/**
 * PackageUrlPolicy tests.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Updates\PackageUrlPolicy;

/**
 * Foreign hosts, http and look-alike hosts are rejected.
 */
class PackageUrlPolicyTest extends TestCase {

	const SERVER = 'https://updates.renesejling.dk';

	/**
	 * Cases.
	 *
	 * @return array<string, array<int, mixed>>
	 */
	public function provider(): array {
		return array(
			'same host'          => array( 'https://updates.renesejling.dk/wp-json/rssupport/v1/download/a/1.0', true ),
			'case insensitive'   => array( 'HTTPS://Updates.Renesejling.DK/x', true ),
			'explicit 443'       => array( 'https://updates.renesejling.dk:443/x', true ),
			'http'               => array( 'http://updates.renesejling.dk/x', false ),
			'foreign host'       => array( 'https://evil.com/x', false ),
			'suffix look-alike'  => array( 'https://updates.renesejling.dk.evil.com/x', false ),
			'prefix look-alike'  => array( 'https://evil-updates.renesejling.dk/x', false ),
			'userinfo trick'     => array( 'https://updates.renesejling.dk@evil.com/x', false ),
			'userinfo on server' => array( 'https://user@updates.renesejling.dk/x', false ),
			'other port'         => array( 'https://updates.renesejling.dk:8443/x', false ),
			'subdomain'          => array( 'https://a.updates.renesejling.dk/x', false ),
			'backslash trick'    => array( 'https://evil.com\\@updates.renesejling.dk/x', false ),
			'whitespace'         => array( "https://updates.renesejling.dk/x\n", false ),
			'protocol relative'  => array( '//updates.renesejling.dk/x', false ),
			'empty'              => array( '', false ),
			'wordpress.org'      => array( 'https://downloads.wordpress.org/plugin/x.zip', false ),
		);
	}

	/**
	 * Checks a URL.
	 *
	 * @dataProvider provider
	 *
	 * @param string $url      URL.
	 * @param bool   $expected Expected.
	 * @return void
	 */
	public function test_is_allowed( string $url, bool $expected ) {
		$this->assertSame( $expected, ( new PackageUrlPolicy() )->is_allowed( $url, self::SERVER ) );
	}

	/**
	 * A broken server URL allows nothing.
	 *
	 * @return void
	 */
	public function test_broken_server_url_allows_nothing() {
		$this->assertFalse( ( new PackageUrlPolicy() )->is_allowed( 'https://updates.renesejling.dk/x', '' ) );
	}
}
