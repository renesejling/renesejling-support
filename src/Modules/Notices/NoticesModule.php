<?php
/**
 * Module "notices": hides WooCommerce.com connect/subscription notices on the Plugins screen for plugins we deliver.
 *
 * Hooks verified in WooCommerce 11.3.1, class WC_Helper_Updater (see docs/vendor-notices.md).
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Notices;

use RSSupport\Modules\ModuleInterface;
use RSSupport\Modules\Updates\UpdatesModule;
use RSSupport\Plugin;

/**
 * Removes the vendor hooks after the vendor has registered them. Nothing here may break a site.
 */
class NoticesModule implements ModuleInterface {

	const HELPER = 'WC_Helper_Updater';

	// Yoast SEO free 29.0, inc/class-addon-manager.php: warns about expired Premium subscriptions on the update row.
	const YOAST_ADDON_MANAGER   = 'WPSEO_Addon_Manager';
	const YOAST_EXPIRED_MESSAGE = 'expired_subscription_warning';

	/**
	 * Per-plugin update-row messages (hook in_plugin_update_message-{basename}).
	 *
	 * @var string[]
	 */
	const UPDATE_MESSAGES = array(
		'add_install_marketplace_plugin_message',
		'add_connect_woocom_plugin_message',
		'display_notice_for_expired_and_expiring_subscriptions',
		'display_notice_for_plugins_without_subscription',
	);

	/**
	 * Notice rows under each plugin (hook after_plugin_row, shared by all plugins).
	 *
	 * @var string[]
	 */
	const ROW_NOTICES = array(
		'display_connect_notice_for_woo_plugins',
		'display_subscription_notice_for_woo_plugins',
	);

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Basenames in scope, cached per request.
	 *
	 * @var string[]|null
	 */
	private $scope = null;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Machine id.
	 *
	 * @return string
	 */
	public function id(): string {
		return 'notices';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Leverandørbeskeder', 'renesejling-support' );
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function description(): string {
		return __( 'Skjuler WooCommerce.com-beskeder om forbindelse og abonnement for plugins, der leveres af opdateringsserveren.', 'renesejling-support' );
	}

	/**
	 * Registers hooks. The vendor registers on admin_init (10) and load-plugins.php (11), so we run after both.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_init', array( $this, 'wrap_row_notices' ), 20 );
		add_action( 'load-plugins.php', array( $this, 'remove_update_messages' ), 12 );
	}

	/**
	 * Replaces the shared row notices with a wrapper that skips plugins in scope.
	 *
	 * @return void
	 */
	public function wrap_row_notices(): void {
		if ( ! class_exists( self::HELPER ) ) {
			return;
		}

		foreach ( self::ROW_NOTICES as $method ) {
			$callback = array( self::HELPER, $method );
			if ( false !== has_action( 'after_plugin_row', $callback ) ) {
				remove_action( 'after_plugin_row', $callback, 10 );
				add_action(
					'after_plugin_row',
					function ( $plugin_file, $plugin_data ) use ( $callback ) {
						if ( ! in_array( $plugin_file, $this->scope(), true ) && is_callable( $callback ) ) {
							call_user_func( $callback, $plugin_file, $plugin_data );
						}
					},
					10,
					2
				);
			}
		}
	}

	/**
	 * Removes the update-row messages for plugins in scope.
	 *
	 * @return void
	 */
	public function remove_update_messages(): void {
		if ( ! class_exists( self::HELPER ) ) {
			return;
		}

		foreach ( $this->scope() as $basename ) {
			$hook = 'in_plugin_update_message-' . $basename;

			foreach ( self::UPDATE_MESSAGES as $method ) {
				remove_action( $hook, array( self::HELPER, $method ), 10 );
			}

			$this->remove_instance_callback( $hook, self::YOAST_ADDON_MANAGER, self::YOAST_EXPIRED_MESSAGE );
		}
	}

	/**
	 * Removes a callback registered as [ $object, $method ] on an object we have no handle to.
	 *
	 * @param string $hook   Hook name.
	 * @param string $owner  Class of the object.
	 * @param string $method Method name.
	 * @return void
	 */
	private function remove_instance_callback( string $hook, string $owner, string $method ): void {
		if ( ! class_exists( $owner ) || ! isset( $GLOBALS['wp_filter'][ $hook ]->callbacks ) || ! is_array( $GLOBALS['wp_filter'][ $hook ]->callbacks ) ) {
			return;
		}

		foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = isset( $callback['function'] ) ? $callback['function'] : null;
				if ( is_array( $function ) && isset( $function[0], $function[1] ) && $function[0] instanceof $owner && $method === $function[1] ) {
					remove_action( $hook, $function, (int) $priority );
				}
			}
		}
	}

	/**
	 * Basenames we deliver, from the cached manifest only (no HTTP).
	 *
	 * @return string[]
	 */
	private function scope(): array {
		if ( null === $this->scope ) {
			$modules     = $this->plugin->modules();
			$this->scope = array();

			if ( isset( $modules['updates'] ) && $modules['updates'] instanceof UpdatesModule && $this->plugin->is_module_enabled( 'updates' ) ) {
				$this->scope = ( new NoticeScope() )->basenames( $modules['updates']->injector()->decisions() );
			}
		}

		return $this->scope;
	}
}
