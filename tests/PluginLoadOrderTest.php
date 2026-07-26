<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Plugin;
use PHPUnit\Framework\TestCase;

final class PluginLoadOrderTest extends TestCase {
	public function test_runtime_registration_waits_for_plugins_loaded(): void {
		$GLOBALS['acmb_test_registered_actions'] = array();
		$GLOBALS['acmb_test_plugins_loaded'] = 0;

		( new Alynt_ClassMarker_Bridge_Plugin() )->run();

		self::assertCount( 3, $GLOBALS['acmb_test_registered_actions'] );
		self::assertSame( 'init', $GLOBALS['acmb_test_registered_actions'][0]['hook'] );
		self::assertSame( array( 'Alynt\\ClassMarkerBridge\\Alynt_ClassMarker_Bridge_Plugin', 'load_textdomain' ), $this->callback_identity( $GLOBALS['acmb_test_registered_actions'][0]['callback'] ) );
		self::assertSame( 'admin_notices', $GLOBALS['acmb_test_registered_actions'][1]['hook'] );
		self::assertSame( 'plugins_loaded', $GLOBALS['acmb_test_registered_actions'][2]['hook'] );
		self::assertSame( 20, $GLOBALS['acmb_test_registered_actions'][2]['priority'] );
	}

	public function test_retention_schedule_waits_for_action_scheduler_initialization(): void {
		$GLOBALS['acmb_test_registered_actions'] = array();
		$GLOBALS['acmb_test_actions_fired']      = array();
		$plugin                                 = new Alynt_ClassMarker_Bridge_Plugin();
		$method                                 = new ReflectionMethod( $plugin, 'schedule_retention' );

		$method->invoke( $plugin, new \Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Retention_Service() );

		self::assertCount( 1, $GLOBALS['acmb_test_registered_actions'] );
		self::assertSame( 'action_scheduler_init', $GLOBALS['acmb_test_registered_actions'][0]['hook'] );
	}

	/** Return a stable class/method identity for an object callback. */
	private function callback_identity( array $callback ): array {
		return array( get_class( $callback[0] ), $callback[1] );
	}
}
