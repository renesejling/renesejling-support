<?php
/**
 * Module contract.
 *
 * @package RSSupport
 */

namespace RSSupport\Modules;

/**
 * A feature that can be switched on or off in settings.
 */
interface ModuleInterface {

	/**
	 * Machine id, used in option rssupport_modules.
	 *
	 * @return string
	 */
	public function id(): string;

	/**
	 * Short label for settings.
	 *
	 * @return string
	 */
	public function label(): string;

	/**
	 * One-line description for settings.
	 *
	 * @return string
	 */
	public function description(): string;

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function boot(): void;
}
