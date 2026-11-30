<?php
/**
 * ManifestVerifier and Signer tests.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Api\ManifestVerifier;
use RSSupport\Crypto\Signer;

// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode, WordPress.WP.AlternativeFunctions.json_encode_json_encode

/**
 * Signature, site binding, rotation and rollback tests.
 */
class ManifestVerifierTest extends TestCase {

	/**
	 * Secret key (raw).
	 *
	 * @var string
	 */
	private $secret;

	/**
	 * Public key (base64).
	 *
	 * @var string
	 */
	private $public;

	/**
	 * Setup.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$pair         = sodium_crypto_sign_keypair();
		$this->secret = sodium_crypto_sign_secretkey( $pair );
		$this->public = base64_encode( sodium_crypto_sign_publickey( $pair ) );
	}

	/**
	 * Builds a manifest body.
	 *
	 * @param array<string, mixed> $override Fields to override.
	 * @return string
	 */
	private function body( array $override = array() ): string {
		return (string) json_encode(
			array_merge(
				array(
					'schema'    => 1,
					'generated' => '2026-11-30T12:00:00Z',
					'site'      => 'kunde.dk',
					'plugins'   => array(),
				),
				$override
			)
		);
	}

	/**
	 * Signs a body with the test key.
	 *
	 * @param string $body Body.
	 * @return string
	 */
	private function sign( string $body ): string {
		return base64_encode( sodium_crypto_sign_detached( $body, $this->secret ) );
	}

	/**
	 * Runs verification with defaults.
	 *
	 * @param string             $body Body.
	 * @param string|null        $sig  Signature, or null to sign the body.
	 * @param array<int, string> $keys Keys, or empty for the test key.
	 * @param string             $site Own site.
	 * @param string             $last Last generated.
	 * @return string Status.
	 */
	private function status( string $body, ?string $sig = null, array $keys = array(), string $site = 'https://www.kunde.dk/', string $last = '' ): string {
		$result = ( new ManifestVerifier() )->verify(
			$body,
			null === $sig ? $this->sign( $body ) : $sig,
			array() === $keys ? array( $this->public ) : $keys,
			$site,
			$last
		);

		return $result['status'];
	}

	/**
	 * Valid manifest is accepted and returned.
	 *
	 * @return void
	 */
	public function test_valid_manifest_is_accepted() {
		$body   = $this->body();
		$result = ( new ManifestVerifier() )->verify( $body, $this->sign( $body ), array( $this->public ), 'kunde.dk', '' );

		$this->assertSame( 'ok', $result['status'] );
		$this->assertSame( 1, $result['manifest']['schema'] );
	}

	/**
	 * Invalid signature, changed byte and unknown key are rejected.
	 *
	 * @return void
	 */
	public function test_bad_signature_cases() {
		$body  = $this->body();
		$other = base64_encode( sodium_crypto_sign_publickey( sodium_crypto_sign_keypair() ) );

		$this->assertSame( 'bad_signature', $this->status( $body, base64_encode( str_repeat( 'x', 64 ) ) ) );
		$this->assertSame( 'bad_signature', $this->status( $body, 'garbage' ) );
		$this->assertSame( 'bad_signature', $this->status( $body, $this->sign( $body ), array( $other ) ) );
		$this->assertSame( 'bad_signature', $this->status( str_replace( 'kunde.dk', 'kunde.dl', $body ), $this->sign( $body ) ) );
	}

	/**
	 * Key rotation: the signing key is second in the list.
	 *
	 * @return void
	 */
	public function test_second_key_in_list_is_accepted() {
		$old = base64_encode( sodium_crypto_sign_publickey( sodium_crypto_sign_keypair() ) );

		$this->assertSame( 'ok', $this->status( $this->body(), null, array( $old, $this->public ) ) );
	}

	/**
	 * Manifest for another site is rejected.
	 *
	 * @return void
	 */
	public function test_wrong_site_is_rejected() {
		$this->assertSame( 'wrong_site', $this->status( $this->body( array( 'site' => 'andet.dk' ) ) ) );
		$this->assertSame( 'wrong_site', $this->status( $this->body(), null, array(), '' ) );
	}

	/**
	 * Older than cached is rejected, equal is accepted.
	 *
	 * @return void
	 */
	public function test_rollback_is_rejected() {
		$this->assertSame( 'stale', $this->status( $this->body(), null, array(), 'kunde.dk', '2026-11-30T12:00:01Z' ) );
		$this->assertSame( 'ok', $this->status( $this->body(), null, array(), 'kunde.dk', '2026-11-30T12:00:00Z' ) );
		$this->assertSame( 'ok', $this->status( $this->body(), null, array(), 'kunde.dk', '2026-11-01T00:00:00Z' ) );
	}

	/**
	 * Signed but malformed manifests are rejected.
	 *
	 * @return void
	 */
	public function test_malformed_manifests() {
		$this->assertSame( 'malformed', $this->status( $this->body( array( 'schema' => 2 ) ) ) );
		$this->assertSame( 'malformed', $this->status( 'not json' ) );
		$this->assertSame( 'malformed', $this->status( $this->body( array( 'generated' => 'nope' ) ) ) );
		$this->assertSame( 'malformed', $this->status( $this->body( array( 'plugins' => 'x' ) ) ) );
	}

	/**
	 * Signer never throws on bad input.
	 *
	 * @return void
	 */
	public function test_signer_never_throws() {
		$signer = new Signer();

		$this->assertFalse( $signer->verify( 'x', '', array() ) );
		$this->assertFalse( $signer->verify( 'x', $this->sign( 'x' ), array( 'zz', '' ) ) );
	}
}
