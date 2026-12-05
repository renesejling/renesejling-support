<?php
/**
 * Which plugins the vendor notices are suppressed for. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules\Notices;

use RSSupport\Updates\UpdateDecider;

/**
 * Only plugins we actually deliver (in the manifest, installed, not excluded) lose their vendor notices.
 */
class NoticeScope {

	/**
	 * Basenames to suppress notices for.
	 *
	 * @param array<string, array{status: string}> $decisions Decisions keyed by basename.
	 * @return string[]
	 */
	public function basenames( array $decisions ): array {
		$out = array();

		foreach ( $decisions as $basename => $decision ) {
			if ( ! is_string( $basename ) || ! isset( $decision['status'] ) ) {
				continue;
			}

			if ( UpdateDecider::EXCLUDED === $decision['status'] || UpdateDecider::NOT_INSTALLED === $decision['status'] ) {
				continue;
			}

			$out[] = $basename;
		}

		return $out;
	}
}
