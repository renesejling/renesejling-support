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

	const PROBE_TO = 'test@mailtest.renesejling.dk';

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
			case 'mail_probe':
				return $this->mail_probe( (string) $data['token'] );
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
	 * Sends one probe mail to the fixed mailtest mailbox. The recipient is fixed, so the route cannot be used to send mail elsewhere.
	 * True only means the mail system accepted it, not that it was delivered.
	 *
	 * @param string $token 16 hex chars, put in the subject so drift can match the mail.
	 *
	 * @return array{ok: bool, message: string}
	 */
	private function mail_probe( string $token ): array {
		$error = '';
		$catch = static function ( $e ) use ( &$error ) {
			$error = $e instanceof \WP_Error ? $e->get_error_message() : '';
		};
		add_action( 'wp_mail_failed', $catch );
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		// Mail plugins (SMTP/Mandrill) can throw; a thrown error must not become a fatal 500.
		try {
			$sent = wp_mail( self::PROBE_TO, 'RS mailtest ' . $token, 'Automatic mail delivery test from ' . $host . '. Safe to delete.' );
		} catch ( \Throwable $e ) {
			$sent  = false;
			$error = get_class( $e ) . ': ' . $e->getMessage();
		}
		remove_action( 'wp_mail_failed', $catch );

		return $this->result( (bool) $sent, $sent ? 'sent' : 'failed: ' . substr( wp_strip_all_tags( $error ), 0, 120 ) );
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
