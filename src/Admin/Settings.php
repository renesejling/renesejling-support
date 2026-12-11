<?php
/**
 * Settings page under Settings > RS Support. Visible and usable for the owner only.
 *
 * @package RSSupport
 */

namespace RSSupport\Admin;

use RSSupport\Api\Client;
use RSSupport\Modules\Updates\DryRunLog;
use RSSupport\Modules\Updates\ExclusionStore;
use RSSupport\Modules\Updates\UpdatesModule;
use RSSupport\Plugin;
use RSSupport\Updates\UpdateDecider;

/**
 * Registers the page and its two admin-post actions (save, fetch now).
 */
class Settings {

	const PAGE = 'rssupport';

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Registers hooks. Nothing is registered for other users.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_post_rssupport_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_rssupport_fetch_now', array( $this, 'handle_fetch_now' ) );
	}

	/**
	 * Adds the page for the owner.
	 *
	 * @return void
	 */
	public function add_page(): void {
		if ( ! rssupport_is_owner() ) {
			return;
		}
		add_options_page( 'RS Support', 'RS Support', 'manage_options', self::PAGE, array( $this, 'render' ) );
	}

	/**
	 * Owner and nonce check. Dies on failure.
	 *
	 * @param string $action Action name without prefix.
	 * @return void
	 */
	private function guard( string $action ): void {
		if ( ! rssupport_is_owner() ) {
			wp_die( esc_html__( 'Du har ikke adgang til dette.', 'renesejling-support' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'rssupport_' . $action );
	}

	/**
	 * Redirects back to the page with a message code.
	 *
	 * @param string $code Message code.
	 * @return void
	 */
	private function back( string $code ): void {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::PAGE,
					'rs_msg' => $code,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Saves module toggles and the exclusion list.
	 *
	 * @return void
	 */
	public function handle_save() {
		$this->guard( 'save' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in guard().
		$enabled = isset( $_POST['modules'] ) && is_array( $_POST['modules'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['modules'] ) ) : array();
		$raw     = isset( $_POST['excluded'] ) ? sanitize_textarea_field( wp_unslash( $_POST['excluded'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$flags = array();
		foreach ( array_keys( $this->plugin->modules() ) as $id ) {
			$flags[ $id ] = in_array( $id, $enabled, true ) ? 1 : 0;
		}
		update_option( Plugin::MODULES_OPTION, $flags, true );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in guard().
		update_option( \RSSupport\Agent\Gate::SETTING_OPTION, isset( $_POST['allow_drift'] ) ? '1' : '0', true );
		( new ExclusionStore() )->save( $raw );

		$this->back( 'saved' );
	}

	/**
	 * Fetches the manifest now, ignoring backoff.
	 *
	 * @return void
	 */
	public function handle_fetch_now() {
		$this->guard( 'fetch_now' );

		delete_transient( Client::BACKOFF_TRANSIENT );
		$this->plugin->client()->refresh();

		$this->back( 'fetched' );
	}

	/**
	 * Renders the page.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! rssupport_is_owner() ) {
			return;
		}

		echo '<div class="wrap"><h1>RS Support</h1>';
		$this->render_message();
		$this->render_status();
		$this->render_form();
		$this->render_decisions();
		$this->render_dry_run_log();
		echo '</div>';
	}

	/**
	 * Notice for the message code in the query string (whitelisted).
	 *
	 * @return void
	 */
	private function render_message(): void {
		$messages = array(
			'saved'   => __( 'Gemt.', 'renesejling-support' ),
			'fetched' => __( 'Manifestet er hentet. Se status nedenfor.', 'renesejling-support' ),
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only message code, whitelisted.
		$code = isset( $_GET['rs_msg'] ) ? sanitize_key( wp_unslash( $_GET['rs_msg'] ) ) : '';
		if ( isset( $messages[ $code ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $messages[ $code ] ) . '</p></div>';
		}
	}

	/**
	 * Human text for the last fetch result.
	 *
	 * @param string $result Result code.
	 * @return string
	 */
	private function result_label( string $result ): string {
		$labels = array(
			''              => __( 'Endnu ikke hentet', 'renesejling-support' ),
			'ok'            => __( '✔ Signatur godkendt', 'renesejling-support' ),
			'no_key'        => __( 'Nøgle mangler i wp-config.php (RSSUPPORT_KEY)', 'renesejling-support' ),
			'http_error'    => __( 'Serveren kunne ikke nås', 'renesejling-support' ),
			'auth_failed'   => __( 'Signatur/auth fejlede: serveren afviste nøglen eller domænet', 'renesejling-support' ),
			'bad_signature' => __( 'Signatur/auth fejlede: ugyldig signatur', 'renesejling-support' ),
			'malformed'     => __( 'Signatur/auth fejlede: ugyldigt manifest', 'renesejling-support' ),
			'wrong_site'    => __( 'Signatur/auth fejlede: manifestet er til et andet site', 'renesejling-support' ),
			'stale'         => __( 'Manifestet er ældre end det cachede og blev afvist', 'renesejling-support' ),
		);

		return isset( $labels[ $result ] ) ? $labels[ $result ] : $result;
	}

	/**
	 * Status block with the fetch button.
	 *
	 * @return void
	 */
	private function render_status(): void {
		$state  = $this->plugin->state()->all();
		$config = $this->plugin->config();
		$mode   = $config->is_dry_run()
			? __( 'DRY-RUN: intet ændres, opdateringer kommer stadig fra leverandørerne', 'renesejling-support' )
			: __( 'LIVE: opdateringer kommer fra serveren', 'renesejling-support' );

		$rows = array(
			__( 'Tilstand', 'renesejling-support' )        => $mode,
			__( 'Server', 'renesejling-support' )          => $config->server_url(),
			__( 'Nøgle', 'renesejling-support' )           => '' === $config->key() ? __( 'Mangler', 'renesejling-support' ) : __( 'Sat', 'renesejling-support' ),
			__( 'Sidste hentning', 'renesejling-support' ) => $state['last_fetch'] > 0 ? wp_date( 'Y-m-d H:i:s', $state['last_fetch'] ) : '–',
			__( 'Resultat', 'renesejling-support' )        => $this->result_label( $state['last_result'] ),
			__( 'Sidst godkendt', 'renesejling-support' )  => $state['last_ok'] > 0 ? wp_date( 'Y-m-d H:i:s', $state['last_ok'] ) : '–',
		);

		echo '<h2>' . esc_html__( 'Status', 'renesejling-support' ) . '</h2><table class="widefat striped" style="max-width:720px"><tbody>';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th style="width:200px">' . esc_html( $label ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
		}
		echo '</tbody></table>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px">';
		echo '<input type="hidden" name="action" value="rssupport_fetch_now">';
		wp_nonce_field( 'rssupport_fetch_now' );
		echo '<button type="submit" class="button">' . esc_html__( 'Hent nu', 'renesejling-support' ) . '</button></form>';
	}


	/**
	 * Module toggles and exclusion list.
	 *
	 * @return void
	 */
	private function render_form(): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="rssupport_save">';
		wp_nonce_field( 'rssupport_save' );

		echo '<h2>' . esc_html__( 'Moduler', 'renesejling-support' ) . '</h2>';
		foreach ( $this->plugin->modules() as $id => $module ) {
			echo '<p><label><input type="checkbox" name="modules[]" value="' . esc_attr( $id ) . '"' . checked( $this->plugin->is_module_enabled( $id ), true, false ) . '> <strong>' . esc_html( $module->label() ) . '</strong></label><br><span class="description">' . esc_html( $module->description() ) . '</span></p>';
		}

		echo '<h2>' . esc_html__( 'Drift', 'renesejling-support' ) . '</h2>';
		echo '<p><label><input type="checkbox" name="allow_drift" value="1"' . checked( \RSSupport\Agent\Gate::is_allowed(), true, false ) . '> <strong>' . esc_html__( 'Tillad drift-tjek', 'renesejling-support' ) . '</strong></label><br><span class="description">' . esc_html__( 'Lader René Sejlings driftsystem læse sundhedsstatus og udføre få, faste rettelser. Ingen persondata forlader sitet.', 'renesejling-support' ) . '</span></p>';

		echo '<h2>' . esc_html__( 'Udelukkede plugins', 'renesejling-support' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Ét plugin pr. linje (f.eks. mit-plugin/mit-plugin.php). Udelukkede plugins røres aldrig af RS Support.', 'renesejling-support' ) . '</p>';
		echo '<textarea name="excluded" rows="6" class="large-text code">' . esc_textarea( implode( "\n", ( new ExclusionStore() )->get() ) ) . '</textarea>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Gem', 'renesejling-support' ) . '</button></p></form>';
	}

	/**
	 * Table with one row per plugin in the manifest.
	 *
	 * @return void
	 */
	private function render_decisions(): void {
		echo '<h2>' . esc_html__( 'Plugins i manifestet', 'renesejling-support' ) . '</h2>';
		$modules = $this->plugin->modules();
		$module  = isset( $modules['updates'] ) ? $modules['updates'] : null;
		if ( ! $module instanceof UpdatesModule ) {
			return;
		}

		$decisions = $module->injector()->decisions();
		if ( array() === $decisions ) {
			echo '<p>' . esc_html__( 'Intet verificeret manifest i cachen.', 'renesejling-support' ) . '</p>';
			return;
		}

		$labels = array(
			UpdateDecider::OFFER         => __( 'Ville tilbyde opdatering', 'renesejling-support' ),
			UpdateDecider::UP_TO_DATE    => __( 'Ajour', 'renesejling-support' ),
			UpdateDecider::EXCLUDED      => __( 'Udelukket', 'renesejling-support' ),
			UpdateDecider::NOT_INSTALLED => __( 'Ikke installeret', 'renesejling-support' ),
			UpdateDecider::REQUIREMENTS  => __( 'Krav ikke opfyldt', 'renesejling-support' ),
		);

		echo '<table class="widefat striped"><thead><tr><th>Plugin</th><th>Version i manifest</th><th>Status</th></tr></thead><tbody>';
		foreach ( $decisions as $basename => $decision ) {
			$status  = isset( $labels[ $decision['status'] ] ) ? $labels[ $decision['status'] ] : $decision['status'];
			$status .= '' !== $decision['reason'] ? ' (' . $decision['reason'] . ')' : '';
			echo '<tr><td>' . esc_html( (string) $basename ) . '</td><td>' . esc_html( $decision['version'] ) . '</td><td>' . esc_html( $status ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * The last "would have offered" entries.
	 *
	 * @return void
	 */
	private function render_dry_run_log(): void {
		echo '<h2>' . esc_html__( 'Seneste "ville have tilbudt"', 'renesejling-support' ) . '</h2>';
		$entries = ( new DryRunLog() )->all();
		if ( array() === $entries ) {
			echo '<p>' . esc_html__( 'Ingen endnu.', 'renesejling-support' ) . '</p>';
			return;
		}

		echo '<ul>';
		foreach ( $entries as $entry ) {
			echo '<li>' . esc_html( wp_date( 'Y-m-d H:i', $entry['time'] ) . ' – ' . $entry['basename'] . ' ' . $entry['version'] ) . '</li>';
		}
		echo '</ul>';
	}
}
