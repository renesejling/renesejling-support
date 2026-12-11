<?php
/**
 * WooCommerce page rules. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

/**
 * Which block or shortcode makes each WooCommerce page work.
 */
class WcPages {

	/**
	 * Needles per page key. Empty list means no content check (shop and my account).
	 *
	 * @return array<string, string[]>
	 */
	public static function needles(): array {
		return array(
			'shop'      => array(),
			'cart'      => array( 'wp:woocommerce/cart', '[woocommerce_cart' ),
			'checkout'  => array( 'wp:woocommerce/checkout', '[woocommerce_checkout' ),
			'myaccount' => array(),
		);
	}

	/**
	 * Whether the content contains any needle.
	 *
	 * @param string   $content Post content.
	 * @param string[] $needles Needles.
	 * @return bool
	 */
	public static function has_any( string $content, array $needles ): bool {
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $content, $needle ) ) {
				return true;
			}
		}

		return false;
	}
}
