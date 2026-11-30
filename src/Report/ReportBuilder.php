<?php
/**
 * Builds the JSON body for POST /report. Pure logic: no WordPress functions.
 *
 * @package RSSupport
 */

namespace RSSupport\Report;

// phpcs:disable WordPress.WP.AlternativeFunctions.json_encode_json_encode, WordPress.WP.AlternativeFunctions.strip_tags_strip_tags

/**
 * Same limits as the server's ReportPayload.
 */
class ReportBuilder {

	const TYPES = array( 'update_ok', 'update_failed', 'deactivated' );

	const LIMITS = array(
		'plugin'  => 100,
		'from'    => 20,
		'to'      => 20,
		'user'    => 60,
		'message' => 1000,
	);

	const MAX_BYTES = 8192;

	/**
	 * Builds a report body.
	 *
	 * @param string $type    One of TYPES.
	 * @param string $plugin  Plugin basename.
	 * @param string $from    Old version.
	 * @param string $to      New version.
	 * @param string $user    User login.
	 * @param string $message Message.
	 * @return string JSON, or an empty string if the type is invalid.
	 */
	public function build( string $type, string $plugin, string $from = '', string $to = '', string $user = '', string $message = '' ): string {
		if ( ! in_array( $type, self::TYPES, true ) ) {
			return '';
		}

		$data = array(
			'type'    => $type,
			'plugin'  => $this->clean( $plugin, self::LIMITS['plugin'] ),
			'from'    => $this->clean( $from, self::LIMITS['from'] ),
			'to'      => $this->clean( $to, self::LIMITS['to'] ),
			'user'    => $this->clean( $user, self::LIMITS['user'] ),
			'message' => $this->clean( $message, self::LIMITS['message'] ),
		);

		$json = json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json || strlen( $json ) > self::MAX_BYTES ) {
			return '';
		}

		return $json;
	}

	/**
	 * Strips tags and control characters and truncates.
	 *
	 * @param string $value Value.
	 * @param int    $limit Maximum characters.
	 * @return string
	 */
	private function clean( string $value, int $limit ): string {
		$value = strip_tags( $value );
		$value = (string) preg_replace( '/[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F\\x7F]/', '', $value );

		return trim( mb_substr( $value, 0, $limit ) );
	}
}
