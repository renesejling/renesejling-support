<?php
/**
 * Decides what to do per manifest plugin. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Updates;

/**
 * Compares manifest plugins with installed plugins.
 */
class UpdateDecider {

	const OFFER         = 'offer';
	const UP_TO_DATE    = 'up_to_date';
	const EXCLUDED      = 'excluded';
	const NOT_INSTALLED = 'not_installed';
	const REQUIREMENTS  = 'requirements';

	/**
	 * Decides per basename.
	 *
	 * @param array<string, array<string, mixed>> $manifest_plugins Plugins from the manifest (slug => data, with "basename" and "version").
	 * @param array<string, string>               $installed         Installed plugins (basename => version).
	 * @param string[]                            $excluded          Excluded basenames.
	 * @param string                              $php               Running PHP version.
	 * @param string                              $wp                Running WordPress version.
	 * @return array<string, array{status: string, version: string, reason: string, plugin: array<string, mixed>}> Keyed by basename.
	 */
	public function decide( array $manifest_plugins, array $installed, array $excluded, string $php, string $wp ): array {
		$out = array();

		foreach ( $manifest_plugins as $plugin ) {
			if ( ! is_array( $plugin ) || empty( $plugin['basename'] ) || empty( $plugin['version'] ) || ! is_string( $plugin['basename'] ) || ! is_string( $plugin['version'] ) ) {
				continue;
			}

			$basename = $plugin['basename'];
			$version  = $plugin['version'];
			$status   = self::OFFER;
			$reason   = '';

			if ( in_array( $basename, $excluded, true ) ) {
				$status = self::EXCLUDED;
			} elseif ( ! isset( $installed[ $basename ] ) ) {
				$status = self::NOT_INSTALLED;
			} elseif ( version_compare( $version, $installed[ $basename ], '<=' ) ) {
				$status = self::UP_TO_DATE;
			} else {
				$requires_php = isset( $plugin['requires_php'] ) && is_string( $plugin['requires_php'] ) ? $plugin['requires_php'] : '';
				$requires_wp  = isset( $plugin['requires'] ) && is_string( $plugin['requires'] ) ? $plugin['requires'] : '';

				if ( '' !== $requires_php && version_compare( $php, $requires_php, '<' ) ) {
					$status = self::REQUIREMENTS;
					$reason = 'PHP ' . $requires_php;
				} elseif ( '' !== $requires_wp && version_compare( $wp, $requires_wp, '<' ) ) {
					$status = self::REQUIREMENTS;
					$reason = 'WordPress ' . $requires_wp;
				}
			}

			$out[ $basename ] = array(
				'status'  => $status,
				'version' => $version,
				'reason'  => $reason,
				'plugin'  => $plugin,
			);
		}

		return $out;
	}
}
