<?php
/**
 * Tests for fix rules.
 *
 * @package RSSupport
 */

namespace RSSupport\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RSSupport\Agent\FixRules;

// phpcs:disable Squiz.Commenting

class AgentFixRulesTest extends TestCase {

	public function test_whitelist(): void {
		$r = new FixRules();
		$this->assertSame( 'ok', $r->validate( array( 'action' => 'flush_cache' ) ) );
		$this->assertSame( 'ok', $r->validate( array( 'action' => 'wc_db_update' ) ) );
		$this->assertSame(
			'ok',
			$r->validate(
				array(
					'action' => 'mail_probe',
					'token'  => '0123456789abcdef',
				)
			)
		);
		$this->assertSame( 'bad_token', $r->validate( array( 'action' => 'mail_probe' ) ) );
		$this->assertSame(
			'bad_token',
			$r->validate(
				array(
					'action' => 'mail_probe',
					'token'  => '0123456789abcdeg',
				)
			)
		);
		$this->assertSame(
			'bad_token',
			$r->validate(
				array(
					'action' => 'mail_probe',
					'token'  => 'abc',
				)
			)
		);
		$this->assertSame( 'bad_action', $r->validate( array( 'action' => 'eval' ) ) );
		$this->assertSame( 'bad_action', $r->validate( 'x' ) );
		$this->assertSame(
			'ok',
			$r->validate(
				array(
					'action'  => 'wc_assign_page',
					'page'    => 'cart',
					'page_id' => 7,
				)
			)
		);
		$this->assertSame(
			'bad_page',
			$r->validate(
				array(
					'action'  => 'wc_assign_page',
					'page'    => 'terms',
					'page_id' => 7,
				)
			)
		);
		$this->assertSame(
			'bad_page_id',
			$r->validate(
				array(
					'action'  => 'wc_assign_page',
					'page'    => 'cart',
					'page_id' => '7',
				)
			)
		);
	}
}
