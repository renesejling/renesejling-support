<?php
/**
 * Injects approved updates from the manifest into the WordPress update transient.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Updates;

use RSSupport\Plugin;
use RSSupport\Updates\PackageUrlPolicy;
use RSSupport\Updates\UpdateDecider;

/**
 * Reads the manifest from the cache only on the read filter. HTTP happens only in the write filter, at most once per cache lifetime.
 */
class Injector {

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
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'on_write' ), 999 );
		add_filter( 'site_transient_update_plugins', array( $this, 'on_read' ), 999 );
		add_filter( 'plugins_api', array( $this, 'plugin_information' ), 20, 3 );
	}

	/**
	 * Write filter: refreshes the manifest if due, then applies it.
	 *
	 * @param mixed $value Transient value.
	 * @return mixed
	 */
	public function on_write( $value ) {
		if ( ! is_object( $value ) ) {
			return $value;
		}

		$client = $this->plugin->client();
		if ( $client->refresh_due() ) {
			$client->refresh();
		}

		$decisions = $this->decisions();
		if ( $this->plugin->config()->is_dry_run() ) {
			( new DryRunLog() )->record( $decisions );
			return $value;
		}

		return $this->apply( $value, $decisions );
	}

	/**
	 * Read filter: uses only the cached manifest. Never makes an HTTP request.
	 *
	 * @param mixed $value Transient value.
	 * @return mixed
	 */
	public function on_read( $value ) {
		if ( ! is_object( $value ) || $this->plugin->config()->is_dry_run() ) {
			return $value;
		}

		return $this->apply( $value, $this->decisions() );
	}

	/**
	 * Decisions for the cached manifest, keyed by basename. Empty without a verified cached manifest.
	 *
	 * @return array<string, array{status: string, version: string, reason: string, plugin: array<string, mixed>}>
	 */
	public function decisions(): array {
		$manifest = $this->plugin->client()->cached_manifest();
		if ( null === $manifest || empty( $manifest['plugins'] ) || ! is_array( $manifest['plugins'] ) ) {
			return array();
		}

		return ( new UpdateDecider() )->decide(
			$manifest['plugins'],
			$this->installed(),
			( new ExclusionStore() )->get(),
			PHP_VERSION,
			get_bloginfo( 'version' )
		);
	}

	/**
	 * Applies decisions. Plugins in the manifest are fully controlled: only an approved, newer, allowed package is offered.
	 *
	 * @param object                                                                                              $transient Update transient.
	 * @param array<string, array{status: string, version: string, reason: string, plugin: array<string, mixed>}> $decisions Decisions.
	 * @return object
	 */
	private function apply( $transient, array $decisions ) {
		if ( array() === $decisions ) {
			return $transient;
		}

		$transient->response  = isset( $transient->response ) && is_array( $transient->response ) ? $transient->response : array();
		$transient->no_update = isset( $transient->no_update ) && is_array( $transient->no_update ) ? $transient->no_update : array();
		$installed            = $this->installed();
		$server               = $this->plugin->config()->server_url();
		$policy               = new PackageUrlPolicy();

		foreach ( $decisions as $basename => $decision ) {
			if ( UpdateDecider::EXCLUDED === $decision['status'] || UpdateDecider::NOT_INSTALLED === $decision['status'] ) {
				continue;
			}

			unset( $transient->response[ $basename ], $transient->no_update[ $basename ] );

			$package = isset( $decision['plugin']['package'] ) && is_string( $decision['plugin']['package'] ) ? $decision['plugin']['package'] : '';
			if ( UpdateDecider::OFFER === $decision['status'] && $policy->is_allowed( $package, $server ) ) {
				$transient->response[ $basename ] = $this->offer( $basename, $decision );
				continue;
			}

			$transient->no_update[ $basename ] = (object) array(
				'id'          => $basename,
				'slug'        => dirname( $basename ),
				'plugin'      => $basename,
				'new_version' => isset( $installed[ $basename ] ) ? $installed[ $basename ] : $decision['version'],
				'url'         => '',
				'package'     => '',
			);
		}

		return $transient;
	}

	/**
	 * Update entry for the transient.
	 *
	 * @param string                                                                               $basename Basename.
	 * @param array{status: string, version: string, reason: string, plugin: array<string, mixed>} $decision Decision.
	 * @return object
	 */
	private function offer( string $basename, array $decision ): object {
		$plugin = $decision['plugin'];

		return (object) array(
			'id'           => $basename,
			'slug'         => dirname( $basename ),
			'plugin'       => $basename,
			'new_version'  => $decision['version'],
			'url'          => '',
			'package'      => (string) $plugin['package'],
			'tested'       => isset( $plugin['tested'] ) ? (string) $plugin['tested'] : '',
			'requires'     => isset( $plugin['requires'] ) ? (string) $plugin['requires'] : '',
			'requires_php' => isset( $plugin['requires_php'] ) ? (string) $plugin['requires_php'] : '',
		);
	}

	/**
	 * "View details" popup for an offered plugin (live mode only).
	 *
	 * @param mixed  $result Result so far.
	 * @param string $action API action.
	 * @param mixed  $args   Request args.
	 * @return mixed
	 */
	public function plugin_information( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) || ! is_string( $args->slug ) || $this->plugin->config()->is_dry_run() ) {
			return $result;
		}

		foreach ( $this->decisions() as $basename => $decision ) {
			if ( UpdateDecider::OFFER !== $decision['status'] || dirname( $basename ) !== $args->slug ) {
				continue;
			}

			$plugin    = $decision['plugin'];
			$changelog = isset( $plugin['changelog'] ) ? (string) $plugin['changelog'] : '';

			return (object) array(
				'name'          => $args->slug,
				'slug'          => $args->slug,
				'version'       => $decision['version'],
				'requires'      => isset( $plugin['requires'] ) ? (string) $plugin['requires'] : '',
				'requires_php'  => isset( $plugin['requires_php'] ) ? (string) $plugin['requires_php'] : '',
				'tested'        => isset( $plugin['tested'] ) ? (string) $plugin['tested'] : '',
				'download_link' => isset( $plugin['package'] ) ? (string) $plugin['package'] : '',
				'sections'      => array( 'changelog' => '<pre>' . esc_html( $changelog ) . '</pre>' ),
			);
		}

		return $result;
	}

	/**
	 * Installed plugins: basename => version.
	 *
	 * @return array<string, string>
	 */
	public function installed(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$out = array();
		foreach ( get_plugins() as $basename => $data ) {
			$out[ (string) $basename ] = (string) $data['Version'];
		}

		return $out;
	}
}
