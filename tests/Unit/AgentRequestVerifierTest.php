<?php
/**
 * Tests for drift request verification.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Agent\RequestVerifier;

// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, Squiz.Commenting

class AgentRequestVerifierTest extends TestCase {

	private $pair;
	private $pub;
	private $kid;

	protected function setUp(): void {
		$this->pair = sodium_crypto_sign_keypair();
		$this->pub  = base64_encode( sodium_crypto_sign_publickey( $this->pair ) );
		$this->kid  = RequestVerifier::key_id( $this->pub );
	}

	private function headers( int $ts = 1000, string $nonce = 'abcdefghijklmnop', string $body = '{}', string $domain = 'kunde.dk' ): array {
		$text = RequestVerifier::message( $this->kid, (string) $ts, $nonce, 'POST', '/rssupport/v1/fix', $body, $domain );
		$sig  = sodium_crypto_sign_detached( $text, sodium_crypto_sign_secretkey( $this->pair ) );

		return array(
			'key_id'    => $this->kid,
			'timestamp' => (string) $ts,
			'nonce'     => $nonce,
			'signature' => base64_encode( $sig ),
		);
	}

	private function check( array $h, string $body = '{}', string $domain = 'kunde.dk', int $now = 1000, ?array $keys = null ): string {
		return ( new RequestVerifier() )->verify( $h, 'POST', '/rssupport/v1/fix', $body, $domain, $now, $keys ?? array( $this->kid => $this->pub ) );
	}

	public function test_valid_request_is_accepted(): void {
		$this->assertSame( 'ok', $this->check( $this->headers() ) );
	}

	public function test_changed_body_is_rejected(): void {
		$this->assertSame( 'bad_signature', $this->check( $this->headers(), '{"a":1}' ) );
	}

	public function test_other_domain_is_rejected(): void {
		$this->assertSame( 'bad_signature', $this->check( $this->headers(), '{}', 'andet.dk' ) );
	}

	public function test_skew_over_300_seconds_is_rejected(): void {
		$this->assertSame( 'skew', $this->check( $this->headers(), '{}', 'kunde.dk', 1301 ) );
		$this->assertSame( 'ok', $this->check( $this->headers(), '{}', 'kunde.dk', 1300 ) );
	}

	public function test_unknown_key_and_missing_headers_are_rejected(): void {
		$this->assertSame( 'unknown_key', $this->check( $this->headers(), '{}', 'kunde.dk', 1000, array( 'zzzz' => $this->pub ) ) );
		$this->assertSame( 'missing', $this->check( array() ) );
	}

	public function test_rotation_second_key_works_and_forged_signature_fails(): void {
		$other = base64_encode( sodium_crypto_sign_publickey( sodium_crypto_sign_keypair() ) );
		$keys  = array(
			RequestVerifier::key_id( $other ) => $other,
			$this->kid                        => $this->pub,
		);
		$this->assertSame( 'ok', $this->check( $this->headers(), '{}', 'kunde.dk', 1000, $keys ) );

		$h           = $this->headers();
		$h['key_id'] = RequestVerifier::key_id( $other );
		$this->assertSame( 'bad_signature', $this->check( $h, '{}', 'kunde.dk', 1000, $keys ) );
	}

	public function test_short_nonce_is_rejected(): void {
		$this->assertSame( 'bad_nonce', $this->check( $this->headers( 1000, 'short' ) ) );
	}
}
