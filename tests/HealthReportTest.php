<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Health_Report;
use PHPUnit\Framework\TestCase;

final class HealthReportTest extends TestCase {
	public function test_snapshot_is_allowlisted_and_contains_only_aggregate_event_health(): void {
		global $wpdb;
		$wpdb          = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row     = array(
			'total_events'          => '4',
			'retryable_event_count' => '1',
			'last_event_at'         => '2026-07-21 11:00:00',
			'next_retry_at'         => '2026-07-21 12:15:00',
		);
		$wpdb->results = array( array( 'overall_status' => 'partially_completed', 'total' => '4' ) );

		$report = ( new Alynt_ClassMarker_Bridge_Health_Report() )->snapshot();
		$json   = wp_json_encode( $report );

		self::assertSame( 1, $report['report_schema'] );
		self::assertSame( '0.1.0', $report['plugin_version'] );
		self::assertSame( 4, $report['aggregate_event_health']['total_events'] );
		self::assertSame( 'critical', $report['overall_severity'] );
		foreach ( array( 'external_event_key', 'normalized_json', 'route_json', 'last_error_message', 'admin_recipient', 'secret', 'token', 'email' ) as $forbidden ) {
			self::assertStringNotContainsString( $forbidden, $json );
		}
	}

	public function test_diagnostics_are_disabled_by_default(): void {
		self::assertFalse( ( new Alynt_ClassMarker_Bridge_Health_Report() )->is_enabled() );
	}
}
