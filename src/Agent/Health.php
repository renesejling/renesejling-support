<?php
/**
 * Builds the health report. Only configuration, versions and counters: no orders, customers or personal data.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

/**
 * Health report for /rssupport/v1/health.
 */
class Health {

	const LOG_TAIL_BYTES = 204800;

	/**
	 * Report.
	 *
	 * @return array<string, mixed>
	 */
	public function report(): array {
		return array(
			'agent_version'    => defined( 'RSSUPPORT_VERSION' ) ? RSSUPPORT_VERSION : '',
			'wp'               => get_bloginfo( 'version' ),
			'php'              => PHP_VERSION,
			'woocommerce'      => $this->woocommerce(),
			'action_scheduler' => $this->action_scheduler(),
			'cron'             => $this->cron(),
			'php_errors'       => $this->php_errors(),
			'mail'             => array( 'failed_24h' => ( new MailFailures() )->count_24h() ),
			'security'         => SecurityWatch::summary( (array) get_option( SecurityWatch::OPTION, array() ), time() ),
		);
	}

	/**
	 * Are the key WooCommerce order e-mails enabled? Option ids are WooCommerce core email settings.
	 *
	 * @return array<string, bool>
	 */
	private function woo_emails(): array {
		$ids = array(
			'new_order'                 => 'woocommerce_new_order_settings',
			'customer_processing_order' => 'woocommerce_customer_processing_order_settings',
			'customer_completed_order'  => 'woocommerce_customer_completed_order_settings',
		);
		$out = array();
		foreach ( $ids as $key => $option ) {
			$settings    = get_option( $option, array() );
			$out[ $key ] = ! is_array( $settings ) || ! isset( $settings['enabled'] ) || 'yes' === $settings['enabled'];
		}
		return $out;
	}

	/**
	 * WooCommerce block. Active false when WooCommerce is missing.
	 *
	 * @return array<string, mixed>
	 */
	private function woocommerce(): array {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_page_id' ) ) {
			return array( 'active' => false );
		}

		$pages = array();
		foreach ( WcPages::needles() as $key => $needles ) {
			$pages[ $key ] = $this->page( $key, $needles );
		}

		$gateways = array();
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
				if ( 'yes' === $gateway->enabled ) {
					$gateways[] = (string) $id;
				}
			}
		}

		return array(
			'active'           => true,
			'version'          => defined( 'WC_VERSION' ) ? WC_VERSION : '',
			'db_update_needed' => class_exists( 'WC_Install' ) && \WC_Install::needs_db_update(),
			'pages'            => $pages,
			'gateways_enabled' => $gateways,
			'emails_enabled'   => $this->woo_emails(),
		);
	}

	/**
	 * One WooCommerce page.
	 *
	 * @param string   $key     shop|cart|checkout|myaccount.
	 * @param string[] $needles Blocks or shortcodes that make the page work. Empty means no content check.
	 * @return array<string, mixed>
	 */
	private function page( string $key, array $needles ): array {
		$id = (int) wc_get_page_id( $key ); // @phpstan-ignore-line -- WooCommerce is not installed in analysis.
		if ( $id <= 0 ) {
			return array(
				'id'     => 0,
				'status' => null,
				'ok'     => false,
				'reason' => 'not_set',
			);
		}

		$status = get_post_status( $id );
		$out    = array(
			'id'     => $id,
			'status' => false === $status ? null : $status,
			'ok'     => 'publish' === $status,
		);
		if ( array() !== $needles ) {
			$content                       = (string) get_post_field( 'post_content', $id );
			$out['has_block_or_shortcode'] = WcPages::has_any( $content, $needles );
			$out['ok']                     = $out['ok'] && $out['has_block_or_shortcode'];
		}

		return $out;
	}

	/**
	 * Action Scheduler counters. Zero when the tables do not exist.
	 *
	 * @return array<string, int>
	 */
	private function action_scheduler(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'actionscheduler_actions';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			return array(
				'failed_24h' => 0,
				'past_due'   => 0,
			);
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$failed = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'failed' AND last_attempt_gmt > %s", $table, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
		$due    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'pending' AND scheduled_date_gmt < %s", $table, gmdate( 'Y-m-d H:i:s', time() - 600 ) ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		return array(
			'failed_24h' => $failed,
			'past_due'   => $due,
		);
	}

	/**
	 * WP-Cron state. Overdue means due more than 10 minutes ago.
	 *
	 * @return array<string, mixed>
	 */
	private function cron(): array {
		$overdue = 0;
		$cron    = _get_cron_array();
		if ( is_array( $cron ) ) {
			foreach ( array_keys( $cron ) as $time ) {
				if ( (int) $time < time() - 600 ) {
					++$overdue;
				}
			}
		}

		return array(
			'disabled'       => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
			'overdue_events' => $overdue,
		);
	}

	/**
	 * Fatal errors from debug.log (last 200 KB only), or null without a log.
	 *
	 * @return array<string, mixed>|null
	 */
	private function php_errors(): ?array {
		if ( ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG ) {
			return null;
		}
		$path = is_string( WP_DEBUG_LOG ) ? WP_DEBUG_LOG : WP_CONTENT_DIR . '/debug.log';
		if ( ! is_readable( $path ) ) {
			return null;
		}

		// phpcs:disable WordPress.WP.AlternativeFunctions
		$size   = (int) filesize( $path );
		$handle = fopen( $path, 'rb' );
		if ( false === $handle ) {
			return null;
		}
		fseek( $handle, max( 0, $size - self::LOG_TAIL_BYTES ) );
		$tail = (string) fread( $handle, self::LOG_TAIL_BYTES );
		fclose( $handle );
		// phpcs:enable WordPress.WP.AlternativeFunctions

		$scanner = new LogScanner();
		$last    = $scanner->last_fatal( $tail, time() );

		return array(
			'fatal_24h'          => $scanner->fatal_count( $tail, time() ),
			'last_fatal_at'      => $last ? $last['at'] : null,
			'last_fatal_message' => $last ? $last['message'] : '',
			'source'             => 'debug.log',
		);
	}
}
