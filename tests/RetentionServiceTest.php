<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Repository;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Retention_Service;
use PHPUnit\Framework\TestCase;

final class RetentionServiceTest extends TestCase {
	public function test_retention_deletion_is_limited_and_clamps_the_configured_window(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->query_result = 3;

		self::assertSame( 3, ( new Alynt_ClassMarker_Bridge_Event_Repository() )->delete_expired( 999, 1000 ) );
		self::assertCount( 1, $wpdb->queries );
		self::assertStringContainsString( 'LIMIT 500', $wpdb->queries[0] );
		self::assertStringContainsString( 'failed_terminal', $wpdb->queries[0] );
	}

	public function test_daily_retention_schedule_is_created_once(): void {
		$GLOBALS['acmb_test_next_scheduled_action'] = false;
		$GLOBALS['acmb_test_recurring_actions'] = array();
		$before = time();
		$service = new Alynt_ClassMarker_Bridge_Retention_Service();
		$service->schedule();

		self::assertCount( 1, $GLOBALS['acmb_test_recurring_actions'] );
		$action = $GLOBALS['acmb_test_recurring_actions'][0];
		self::assertSame( Alynt_ClassMarker_Bridge_Retention_Service::HOOK, $action['hook'] );
		self::assertSame( DAY_IN_SECONDS, $action['interval'] );
		self::assertGreaterThanOrEqual( $before + HOUR_IN_SECONDS, $action['timestamp'] );

		$GLOBALS['acmb_test_next_scheduled_action'] = 123;
		$service->schedule();
		self::assertCount( 1, $GLOBALS['acmb_test_recurring_actions'] );
	}

	public function test_retention_database_failure_is_not_reported_as_an_empty_batch(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->query_result = false;

		$this->expectException( RuntimeException::class );
		$this->expectExceptionMessage( 'Bridge event retention cleanup could not complete.' );

		( new Alynt_ClassMarker_Bridge_Event_Repository() )->delete_expired( 90 );
	}
}
