<?php
/**
 * Verifies a signed manifest. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Api;

use RSSupport\Crypto\Signer;
use RSSupport\Domain\DomainNormalizer;

/**
 * Checks signature, schema, site binding and freshness of a manifest body.
 */
class ManifestVerifier {

	const OK            = 'ok';
	const BAD_SIGNATURE = 'bad_signature';
	const MALFORMED     = 'malformed';
	const WRONG_SITE    = 'wrong_site';
	const STALE         = 'stale';

	/**
	 * Signer.
	 *
	 * @var Signer
	 */
	private $signer;

	/**
	 * Constructor.
	 *
	 * @param Signer|null $signer Signer.
	 */
	public function __construct( ?Signer $signer = null ) {
		$this->signer = $signer ? $signer : new Signer();
	}

	/**
	 * Verifies a manifest.
	 *
	 * @param string   $body           Raw body exactly as received.
	 * @param string   $sig_b64        Signature header value.
	 * @param string[] $public_keys    Trusted public keys.
	 * @param string   $own_site       This site's URL or domain.
	 * @param string   $last_generated Newest accepted "generated" so far, or an empty string.
	 * @return array{status: string, manifest: array<string, mixed>|null}
	 */
	public function verify( string $body, string $sig_b64, array $public_keys, string $own_site, string $last_generated ): array {
		if ( ! $this->signer->verify( $body, $sig_b64, $public_keys ) ) {
			return $this->fail( self::BAD_SIGNATURE );
		}

		$data = json_decode( $body, true );
		if ( ! is_array( $data ) || ! isset( $data['schema'], $data['site'], $data['generated'], $data['plugins'] ) ) {
			return $this->fail( self::MALFORMED );
		}
		if ( 1 !== $data['schema'] || ! is_string( $data['site'] ) || ! is_string( $data['generated'] ) || ! is_array( $data['plugins'] ) ) {
			return $this->fail( self::MALFORMED );
		}

		$generated = strtotime( $data['generated'] );
		if ( false === $generated ) {
			return $this->fail( self::MALFORMED );
		}

		$normalizer = new DomainNormalizer();
		$expected   = $normalizer->normalize( $own_site );
		if ( '' === $expected || $normalizer->normalize( $data['site'] ) !== $expected ) {
			return $this->fail( self::WRONG_SITE );
		}

		if ( '' !== $last_generated ) {
			$previous = strtotime( $last_generated );
			if ( false !== $previous && $generated < $previous ) {
				return $this->fail( self::STALE );
			}
		}

		return array(
			'status'   => self::OK,
			'manifest' => $data,
		);
	}

	/**
	 * Failure result.
	 *
	 * @param string $status Status.
	 * @return array{status: string, manifest: null}
	 */
	private function fail( string $status ): array {
		return array(
			'status'   => $status,
			'manifest' => null,
		);
	}
}
