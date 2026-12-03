<?php
/**
 * Self-update of this plugin from GitHub release assets.
 *
 * @package RSSupport
 */

namespace RSSupport\Updates;

/**
 * Wraps Plugin Update Checker. Never lets a failure reach the site.
 */
class SelfUpdater {

	const REPO_URL = 'https://github.com/renesejling/renesejling-support/';

	const SLUG = 'renesejling-support';

	/**
	 * Registers the update checker.
	 *
	 * @param string $plugin_file Main plugin file.
	 * @return void
	 */
	public static function register( string $plugin_file ): void {
		if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v6\PucFactory' ) ) {
			return;
		}

		try {
			$checker = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker( self::REPO_URL, $plugin_file, self::SLUG );
			// Only the zip built by the release workflow, never the auto-generated source zip.
			// phpcs:ignore Generic.Commenting.DocComment.MissingShort -- type hint for PHPStan.
			/** @var \YahnisElsts\PluginUpdateChecker\v6p0\Vcs\GitHubApi $api */
			$api = $checker->getVcsApi();
			$api->enableReleaseAssets( '/renesejling-support\.zip$/i', \YahnisElsts\PluginUpdateChecker\v6p0\Vcs\Api::REQUIRE_RELEASE_ASSETS );
		} catch ( \Throwable $e ) {
			unset( $e ); // Self-update is optional: do nothing.
		}
	}
}
