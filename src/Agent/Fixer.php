<?php
/**
 * Runs the whitelisted fix actions.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

/**
 * Each method returns array( ok, message ). Nothing here touches orders or customers.
 */
class Fixer {

	/**
	 * Runs a validated action.
	 *
	 * @param array<string, mixed> $data Validated body.
	 * @return array{ok: bool, message: string}
	 */
	public function run( array $data ): array {
		switch ( $data['action'] ) {
			case 'wc_assign_page':
				return $this->assign_page( (string) $data['page'], (int) $data['page_id'] );
			case 'flush_cache':
				return $this->flush_cache();
			default:
				return $this->db_update();
		}
	}

	/**
	 * Assigns a WooCommerce page. The page must be published and contain the right block or shortcode.
	 *
	 * @param string $page    shop|cart|checkout|myaccount.
	 * @param int    $page_id Post id.
	 * @return array{ok: bool, message: string}
	 */
	private function assign_page( string $page, int $page_id ): array {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $this->result( false, 'woocommerce_inactive' );
		}
		$post = get_post( $page_id );
		if ( ! $post || 'page' !== $post->post_type || 'publish' !== $post->post_status ) {
			return $this->result( false, 'page_not_published' );
		}
		$needles = WcPages::needles()[ $page ];
		if ( array() !== $needles && ! WcPages::has_any( (string) $post->post_content, $needles ) ) {
			return $this->result( false, 'missing_block_or_shortcode' );
		}
		update_option( 'woocommerce_' . $page . '_page_id', $page_id );

		return $this->result( true, 'assigned' );
	}

	/**
	 * Flushes object cache and known cache plugins when active.
	 *
	 * @return array{ok: bool, message: string}
	 */
	private function flush_cache(): array {
		wp_cache_flush();
		$done = array( 'object_cache' );
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
			$done[] = 'w3tc';
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
			$done[] = 'wp_rocket';
		}
		// FlyingPress is left out until its purge call is verified in the installed version (docs/vendor-notices.md).

		return $this->result( true, implode( ',', $done ) );
	}

	/**
	 * Runs the WooCommerce database update.
	 *
	 * @return array{ok: bool, message: string}
	 */
	private function db_update(): array {
		if ( ! class_exists( 'WC_Install' ) ) {
			return $this->result( false, 'woocommerce_inactive' );
		}
		if ( ! \WC_Install::needs_db_update() ) {
			return $this->result( true, 'nothing_to_do' );
		}
		// WooCommerce only queues the steps in Action Scheduler, so "queued" is the honest result.
		\WC_Install::run_manual_database_update();

		return $this->result( true, 'queued' );
	}

	/**
	 * Result.
	 *
	 * @param bool   $ok      Success.
	 * @param string $message Short code.
	 * @return array{ok: bool, message: string}
	 */
	private function result( bool $ok, string $message ): array {
		return array(
			'ok'      => $ok,
			'message' => $message,
		);
	}
}
