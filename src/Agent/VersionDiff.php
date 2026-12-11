<?php
/**
 * Compares plugin version snapshots. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Agent;

/**
 * Finds what changed regardless of who updated (BlogVault, Lendl, WordPress or René).
 */
class VersionDiff {

	/**
	 * Plugins whose version changed. Newly installed plugins are not updates and are skipped.
	 *
	 * @param array<string, string> $before Slug => version.
	 * @param array<string, string> $after  Slug => version.
	 * @return array<int, array{slug: string, from: string, to: string}>
	 */
	public function changed( array $before, array $after ): array {
		$items = array();
		foreach ( $after as $slug => $to ) {
			if ( isset( $before[ $slug ] ) && $before[ $slug ] !== $to ) {
				$items[] = array(
					'slug' => (string) $slug,
					'from' => (string) $before[ $slug ],
					'to'   => (string) $to,
				);
			}
		}

		return $items;
	}
}
