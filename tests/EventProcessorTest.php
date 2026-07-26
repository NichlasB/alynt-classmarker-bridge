<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Processor;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Completion;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Infinity_Processor;
use PHPUnit\Framework\TestCase;

final class EventProcessorTest extends TestCase {
	public function test_schedules_a_bounded_retry_in_the_bridge_group(): void {
		$GLOBALS['acmb_test_scheduled_actions'] = array();
		$before = time();

		self::assertTrue( ( new Alynt_ClassMarker_Bridge_Event_Processor() )->enqueue_retry( 42, 'infinity', 2 ) );
		self::assertCount( 1, $GLOBALS['acmb_test_scheduled_actions'] );
		$action = $GLOBALS['acmb_test_scheduled_actions'][0];
		self::assertSame( Alynt_ClassMarker_Bridge_Event_Processor::RETRY_HOOK, $action['hook'] );
		self::assertSame( array( 'event_id' => 42, 'stage' => 'infinity' ), $action['arguments'] );
		self::assertSame( 'alynt_classmarker_bridge', $action['group'] );
		self::assertGreaterThanOrEqual( $before + 120, $action['timestamp'] );
	}

	public function test_does_not_schedule_beyond_the_retry_limit(): void {
		$GLOBALS['acmb_test_scheduled_actions'] = array();

		self::assertFalse( ( new Alynt_ClassMarker_Bridge_Event_Processor() )->enqueue_retry( 42, 'infinity', 6 ) );
		self::assertSame( array(), $GLOBALS['acmb_test_scheduled_actions'] );
	}

	public function test_infinity_sync_fails_closed_when_the_stored_route_snapshot_is_invalid(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row = array(
			'id' => 91,
			'certificate_status' => 'succeeded',
			'normalized_json' => '{}',
			'route_json' => '{not-json}',
			'stage_attempts' => '{}',
		);

		( new Alynt_ClassMarker_Bridge_Infinity_Processor() )->process( 91 );

		self::assertSame( 'failed_terminal', $wpdb->update_data['infinity_status'] );
		self::assertSame( 'acmb_infinity_route_snapshot_invalid', $wpdb->update_data['last_error_code'] );
	}

	public function test_email_retry_fails_closed_when_the_stored_snapshots_are_invalid(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row = array(
			'id' => 91,
			'student_email_status' => 'failed_retryable',
			'normalized_json' => '{}',
			'route_json' => '{not-json}',
			'stage_attempts' => '{}',
		);

		( new Alynt_ClassMarker_Bridge_Event_Processor() )->retry_stage( 91, 'student_email' );

		self::assertSame( 'failed_terminal', $wpdb->update_data['student_email_status'] );
		self::assertSame( 'acmb_route_snapshot_invalid', $wpdb->update_data['last_error_code'] );
	}

	public function test_completion_requires_every_stage_to_have_succeeded(): void {
		$complete  = array(
			'certificate_status'   => 'succeeded',
			'student_email_status' => 'succeeded',
			'admin_email_status'   => 'succeeded',
			'infinity_status'      => 'succeeded',
		);

		self::assertTrue( Alynt_ClassMarker_Bridge_Event_Completion::all_stages_succeeded( $complete ) );
		$complete['admin_email_status'] = 'failed_retryable';
		self::assertFalse( Alynt_ClassMarker_Bridge_Event_Completion::all_stages_succeeded( $complete ) );
	}

	public function test_admin_recipient_resolution_accepts_legacy_route_without_optional_key(): void {
		$processor = new Alynt_ClassMarker_Bridge_Event_Processor();
		$method    = new ReflectionMethod( $processor, 'resolve_admin_recipient' );

		self::assertSame(
			'global-admin@example.test',
			$method->invoke( $processor, array(), array( 'admin_recipient' => 'global-admin@example.test' ) )
		);
		self::assertSame(
			'route-admin@example.test',
			$method->invoke(
				$processor,
				array( 'admin_recipient' => 'route-admin@example.test' ),
				array( 'admin_recipient' => 'global-admin@example.test' )
			)
		);
	}
}
