<?php
/**
 * Watches role escalation and signup settings. Stores time, type, user id and roles only: no e-mail, login or IP.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

/**
 * Security event recorder.
 */
class SecurityWatch {

	const OPTION = 'rssupport_security_events';
	const WINDOW = 86400;
	const MAX    = 50;
	const BURST  = 20;
	const CAPS   = array( 'manage_options', 'edit_users', 'promote_users', 'install_plugins', 'edit_plugins', 'manage_woocommerce' );

	/**
	 * Hook into core.
	 */
	public function register(): void {
		add_action( 'set_user_role', array( $this, 'on_role' ), 10, 3 );
		add_action( 'add_user_role', array( $this, 'on_add_role' ), 10, 2 );
		add_action( 'user_register', array( $this, 'on_register' ), 10, 1 );
		add_action( 'update_option_default_role', array( $this, 'on_default_role' ), 10, 2 );
		add_action( 'update_option_users_can_register', array( $this, 'on_can_register' ), 10, 2 );
	}

	/**
	 * A user got a new role.
	 *
	 * @param int      $user_id   User id.
	 * @param string   $role      New role.
	 * @param string[] $old_roles Previous roles.
	 */
	public function on_role( $user_id, $role, $old_roles = array() ): void {
		$this->escalation( (int) $user_id, (string) $role, (string) reset( $old_roles ) );
	}

	/**
	 * A user was given an extra role.
	 *
	 * @param int    $user_id User id.
	 * @param string $role    New role.
	 */
	public function on_add_role( $user_id, $role ): void {
		$this->escalation( (int) $user_id, (string) $role, '' );
	}

	/**
	 * A new user registered.
	 *
	 * @param int $user_id User id.
	 */
	public function on_register( $user_id ): void {
		$this->store( array( 'type' => 'signup' ) );
		$user = get_userdata( (int) $user_id );
		if ( $user && ! empty( $user->roles ) ) {
			$this->escalation( (int) $user_id, (string) reset( $user->roles ), '' );
		}
	}

	/**
	 * Default role changed.
	 *
	 * @param mixed $old_value Old value.
	 * @param mixed $value     New value.
	 */
	public function on_default_role( $old_value, $value ): void {
		if ( $this->role_privileged( (string) $value ) ) {
			$this->store( array( 'type' => 'setting' ) );
		}
	}

	/**
	 * Open registration changed.
	 *
	 * @param mixed $old_value Old value.
	 * @param mixed $value     New value.
	 */
	public function on_can_register( $old_value, $value ): void {
		if ( ! empty( $value ) ) {
			$this->store( array( 'type' => 'setting' ) );
		}
	}

	/**
	 * Record a privileged role assignment.
	 *
	 * @param int    $user_id User id.
	 * @param string $role    New role.
	 * @param string $old     Old role.
	 */
	private function escalation( int $user_id, string $role, string $old ): void {
		if ( $this->role_privileged( $role ) ) {
			$this->store(
				array(
					'type' => 'escalation',
					'user' => $user_id,
					'role' => $role,
					'old'  => $old,
				)
			);
		}
	}

	/**
	 * Does the role have a privileged capability?
	 *
	 * @param string $role Role slug.
	 */
	private function role_privileged( string $role ): bool {
		$obj = get_role( $role );
		return $obj ? self::is_privileged( array_keys( array_filter( (array) $obj->capabilities ) ) ) : false;
	}

	/**
	 * Save an event unless the owner caused it. Never throws.
	 *
	 * @param array<string,mixed> $event Event.
	 */
	private function store( array $event ): void {
		try {
			if ( function_exists( 'rssupport_is_owner' ) && rssupport_is_owner() ) {
				return;
			}
			$event['t'] = time();
			update_option( self::OPTION, self::add( (array) get_option( self::OPTION, array() ), $event, time() ), false );
		} catch ( \Throwable $e ) {
			return;
		}
	}

	/**
	 * Is any capability privileged?
	 *
	 * @param string[] $caps Capability names.
	 */
	public static function is_privileged( array $caps ): bool {
		return count( array_intersect( $caps, self::CAPS ) ) > 0;
	}

	/**
	 * Add an event, drop old ones and cap the list.
	 *
	 * @param array<int,mixed>    $events Existing events.
	 * @param array<string,mixed> $e      New event.
	 * @param int                 $now    Current time.
	 * @return array<int,array<string,mixed>>
	 */
	public static function add( array $events, array $e, int $now ): array {
		$events   = self::recent( $events, $now );
		$e['t']   = $now;
		$events[] = $e;
		return array_slice( $events, -self::MAX );
	}

	/**
	 * Summary for the health report.
	 *
	 * @param array<int,mixed> $events Events.
	 * @param int              $now    Current time.
	 * @return array<string,mixed>
	 */
	public static function summary( array $events, int $now ): array {
		$events = self::recent( $events, $now );
		$esc    = 0;
		$set    = 0;
		$hours  = array();
		$recent = array();
		foreach ( $events as $e ) {
			$type = (string) ( $e['type'] ?? '' );
			if ( 'escalation' === $type ) {
				++$esc;
				$recent[] = array(
					'user' => (int) ( $e['user'] ?? 0 ),
					'role' => (string) ( $e['role'] ?? '' ),
					'old'  => (string) ( $e['old'] ?? '' ),
				);
			} elseif ( 'setting' === $type ) {
				++$set;
			} elseif ( 'signup' === $type ) {
				$h           = intdiv( (int) $e['t'], 3600 );
				$hours[ $h ] = ( $hours[ $h ] ?? 0 ) + 1;
			}
		}
		return array(
			'escalations_24h' => $esc,
			'settings_24h'    => $set,
			'signups_1h_max'  => $hours ? max( $hours ) : 0,
			'recent'          => array_slice( $recent, -5 ),
		);
	}

	/**
	 * Events inside the window, with a valid timestamp.
	 *
	 * @param array<int,mixed> $events Events.
	 * @param int              $now    Current time.
	 * @return array<int,array<string,mixed>>
	 */
	private static function recent( array $events, int $now ): array {
		$out = array();
		foreach ( $events as $e ) {
			if ( is_array( $e ) && isset( $e['t'] ) && is_numeric( $e['t'] ) && (int) $e['t'] > $now - self::WINDOW && (int) $e['t'] <= $now ) {
				$out[] = $e;
			}
		}
		return $out;
	}
}
