<?php
/**
 * Plugin bootstrap and module loader.
 *
 * @package RSSupport
 */

namespace RSSupport;

use RSSupport\Api\Client;
use RSSupport\Admin\Settings;
use RSSupport\Guard\Protection;
use RSSupport\Modules\ModuleInterface;
use RSSupport\Modules\Notices\NoticesModule;
use RSSupport\Modules\Updates\UpdatesModule;

/**
 * Wires services together and boots enabled modules.
 */
class Plugin {

	const MODULES_OPTION = 'rssupport_modules';

	/**
	 * Instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * State.
	 *
	 * @var State
	 */
	private $state;

	/**
	 * Modules by id.
	 *
	 * @var array<string, ModuleInterface>
	 */
	private $modules = array();

	/**
	 * Boots the plugin once.
	 *
	 * @return Plugin
	 */
	public static function boot(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}

		return self::$instance;
	}

	/**
	 * Instance after boot.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		return self::boot();
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->config = new Config();
		$this->state  = new State();
		$this->client = new Client( $this->config, $this->state );
	}

	/**
	 * Registers modules and boots the enabled ones.
	 *
	 * @return void
	 */
	private function init(): void {
		$this->modules['updates'] = new UpdatesModule( $this );
		$this->modules['notices'] = new NoticesModule( $this );

		( new Protection( $this ) )->register();
		( new \RSSupport\Agent\Rest( $this->config ) )->register();
		( new \RSSupport\Agent\Pinger( $this->config ) )->register();
		( new \RSSupport\Agent\MailFailures() )->register();
		( new \RSSupport\Agent\SecurityWatch() )->register();

		if ( is_admin() ) {
			( new Settings( $this ) )->register();
		}

		foreach ( $this->modules as $id => $module ) {
			if ( $this->is_module_enabled( $id ) ) {
				$module->boot();
			}
		}
	}

	/**
	 * Whether a module is enabled. Modules are on by default.
	 *
	 * @param string $id Module id.
	 * @return bool
	 */
	public function is_module_enabled( string $id ): bool {
		$stored = get_option( self::MODULES_OPTION, array() );

		return ! is_array( $stored ) || ! isset( $stored[ $id ] ) || ! empty( $stored[ $id ] );
	}

	/**
	 * Modules by id.
	 *
	 * @return array<string, ModuleInterface>
	 */
	public function modules(): array {
		return $this->modules;
	}

	/**
	 * Config.
	 *
	 * @return Config
	 */
	public function config(): Config {
		return $this->config;
	}

	/**
	 * State.
	 *
	 * @return State
	 */
	public function state(): State {
		return $this->state;
	}

	/**
	 * Client.
	 *
	 * @return Client
	 */
	public function client(): Client {
		return $this->client;
	}
}
