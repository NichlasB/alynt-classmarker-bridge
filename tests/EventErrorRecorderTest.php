<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Error_Recorder;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Processor;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Repository;
use PHPUnit\Framework\TestCase;

final class EventErrorRecorderTest extends TestCase {
	public function test_retryable_stage_error_schedules_a_bounded_recovery_action(): void {
		global $wpdb;
		$GLOBALS['acmb_test_scheduled_actions'] = array();
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row = array( 'stage_attempts' => wp_json_encode( array( 'infinity' => 4 ) ) );

		( new Alynt_ClassMarker_Bridge_Event_Error_Recorder() )->record(
			new Alynt_ClassMarker_Bridge_Event_Repository(),
			91,
			'infinity',
			new WP_Error( 'temporary', 'Temporary failure.', array( 'retryable' => true ) )
		);

		self::assertCount( 1, $GLOBALS['acmb_test_scheduled_actions'] );
		self::assertSame( Alynt_ClassMarker_Bridge_Event_Processor::RETRY_HOOK, $GLOBALS['acmb_test_scheduled_actions'][0]['hook'] );
		self::assertArrayHasKey( 'next_retry_at', $wpdb->update_data );
	}

	public function test_retry_limit_becomes_terminal_without_another_action(): void {
		global $wpdb;
		$GLOBALS['acmb_test_scheduled_actions'] = array();
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row = array( 'stage_attempts' => wp_json_encode( array( 'infinity' => 5 ) ) );

		( new Alynt_ClassMarker_Bridge_Event_Error_Recorder() )->record(
			new Alynt_ClassMarker_Bridge_Event_Repository(),
			91,
			'infinity',
			new WP_Error( 'temporary', 'Temporary failure.', array( 'retryable' => true ) )
		);

		self::assertSame( array(), $GLOBALS['acmb_test_scheduled_actions'] );
		self::assertSame( 'failed_terminal', $wpdb->update_data['overall_status'] );
		self::assertTrue(
			(bool) array_filter(
				$wpdb->update_history,
				static function ( array $update ): bool {
					return 'acmb_retry_exhausted' === ( $update['last_error_code'] ?? '' );
				}
			)
		);
	}
}
