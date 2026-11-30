<?php
/**
 * Prevents anyone but the owner from deactivating or deleting this plugin.
 *
 * @package RSSupport
 */

namespace RSSupport\Guard;

use RSSupport\Plugin;

/**
 * Action links, request blocking and a restore of the active-plugins option. WP-CLI and RSSUPPORT_UNPROTECTED bypass it.
 *
 * Hooks (verified against WordPress source): plugin_action_links_{$plugin_file}, network_admin_plugin_action_links_{$plugin_file},
 * admin_init, delete_plugin, pre_update_option_{$option}, pre_update_site_option_{$option}.
 */
class Protection {

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Basename of this plugin.
	 *
	 * @var string
	 */
	private $basename;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin   = $plugin;
		$this->basename = plugin_basename( RSSUPPORT_FILE );
	}

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'plugin_action_links_' . $this->basename, array( $this, 'filter_links' ) );
		add_filter( 'network_admin_plugin_action_links_' . $this->basename, array( $this, 'filter_links' ) );
		add_action( 'admin_init', array( $this, 'block_request' ) );
		add_action( 'delete_plugin', array( $this, 'block_delete' ) );
		add_filter( 'pre_update_option_active_plugins', array( $this, 'restore_active' ), 10, 2 );
		add_filter( 'pre_update_site_option_active_sitewide_plugins', array( $this, 'restore_active' ), 10, 2 );
	}

	/**
	 * Whether the current context may deactivate or delete the plugin: owner, WP-CLI or emergency exit.
	 *
	 * @return bool
	 */
	private function is_allowed(): bool {
		return $this->plugin->config()->is_unprotected() || ( defined( 'WP_CLI' ) && WP_CLI ) || rssupport_is_owner();
	}

	/**
	 * Removes the Deactivate and Delete links for everyone but the owner.
	 *
	 * @param mixed $links Action links.
	 * @return mixed
	 */
	public function filter_links( $links ) {
		if ( ! is_array( $links ) || $this->is_allowed() ) {
			return $links;
		}
		unset( $links['deactivate'], $links['delete'] );

		return $links;
	}

	/**
	 * Stops direct and bulk deactivate/delete requests on plugins.php.
	 *
	 * @return void
	 */
	public function block_request(): void {
		global $pagenow;
		if ( 'plugins.php' !== $pagenow || $this->is_allowed() ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification -- Read-only matching. The request is only ever blocked here, never acted on.
		$actions = array();
		foreach ( array( 'action', 'action2' ) as $field ) {
			if ( isset( $_REQUEST[ $field ] ) && is_string( $_REQUEST[ $field ] ) ) {
				$actions[] = sanitize_key( wp_unslash( $_REQUEST[ $field ] ) );
			}
		}
		$plugin  = isset( $_REQUEST['plugin'] ) && is_string( $_REQUEST['plugin'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['plugin'] ) ) : '';
		$checked = array();
		if ( isset( $_REQUEST['checked'] ) && is_array( $_REQUEST['checked'] ) ) {
			$clean = map_deep( wp_unslash( $_REQUEST['checked'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised by map_deep().
			foreach ( $clean as $item ) {
				if ( is_string( $item ) ) {
					$checked[] = $item;
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification

		if ( ( new BlockedRequest() )->targets( $actions, $plugin, $checked, $this->basename ) ) {
			$this->deny();
		}
	}

	/**
	 * Stops deletion by any route (including AJAX), as the action cannot be cancelled in any other way.
	 *
	 * @param mixed $plugin_file Plugin basename.
	 * @return void
	 */
	public function block_delete( $plugin_file ): void {
		if ( $plugin_file === $this->basename && ! $this->is_allowed() ) {
			$this->deny();
		}
	}

	/**
	 * Puts the plugin back if a logged-in non-owner removed it from the active list. Cron, REST without a user and CLI are left alone.
	 *
	 * @param mixed $new_value New option value.
	 * @param mixed $old_value Old option value.
	 * @return mixed
	 */
	public function restore_active( $new_value, $old_value ) {
		if ( ! is_user_logged_in() || $this->is_allowed() ) {
			return $new_value;
		}

		return ( new ActivePluginsRestorer() )->restore( $new_value, $old_value, $this->basename );
	}

	/**
	 * Ends the request with a 403 message.
	 *
	 * @return void
	 */
	private function deny(): void {
		wp_die(
			esc_html__( 'Dette plugin er en del af din serviceaftale og kan ikke deaktiveres eller slettes. Kontakt René Sejling.', 'renesejling-support' ),
			esc_html__( 'Handlingen er spærret', 'renesejling-support' ),
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}
}
