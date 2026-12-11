<?php
/**
 * Tests for the log scanner.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Agent\LogScanner;

// phpcs:disable Squiz.Commenting

class AgentLogScannerTest extends TestCase {

	public function test_counts_only_recent_fatals(): void {
		$now  = strtotime( '10-Dec-2026 12:00:00 UTC' );
		$log  = "[10-Dec-2026 11:00:00 UTC] PHP Fatal error:  Boom in x.php\n";
		$log .= "[10-Dec-2026 11:30:00 UTC] PHP Warning:  not counted\n";
		$log .= "[08-Dec-2026 11:00:00 UTC] PHP Fatal error:  too old\n";
		$log .= "[10-Dec-2026 10:00:00 UTC] PHP Parse error:  syntax\n";

		$this->assertSame( 2, ( new LogScanner() )->fatal_count( $log, $now ) );
		$this->assertSame( 0, ( new LogScanner() )->fatal_count( '', $now ) );
	}
}
