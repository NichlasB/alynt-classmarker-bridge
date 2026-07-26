<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Repository;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Health_Repository;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Event_Query_Repository;
use PHPUnit\Framework\TestCase;

final class EventRepositoryTest extends TestCase {
	public function test_persists_the_route_selected_at_webhook_intake(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();

		$route = array(
			'route_id' => 'clinical-herbology-link',
			'revision' => 3,
			'enabled'  => true,
			'test_id'  => 2439664,
		);
		$result = ( new Alynt_ClassMarker_Bridge_Event_Repository() )->insert_or_get(
			'classmarker:link:123',
			array( 'payload_type' => 'link', 'warning_codes' => array() ),
			hash( 'sha256', 'raw-payload' ),
			$route
		);

		self::assertSame( 91, $result['id'] );
		self::assertSame( 'clinical-herbology-link', $wpdb->insert_data['route_id'] );
		self::assertSame( 3, $wpdb->insert_data['route_revision'] );
		self::assertSame( $route, json_decode( $wpdb->insert_data['route_json'], true ) );
	}

	public function test_recognizes_an_identical_redelivery_without_a_second_event(): void {
		global $wpdb;
		$hash  = hash( 'sha256', 'raw-payload' );
		$wpdb  = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->insert_result = false;
		$wpdb->row = array( 'id' => 91, 'payload_hash' => $hash, 'certificate_status' => 'not_applicable', 'overall_status' => 'queued' );

		$result = ( new Alynt_ClassMarker_Bridge_Event_Repository() )->insert_or_get( 'classmarker:link:123', array( 'payload_type' => 'link' ), $hash );

		self::assertSame( array( 'id' => 91, 'duplicate' => true, 'changed' => false, 'overall_status' => 'queued' ), $result );
		self::assertSame( array(), $wpdb->queries );
		self::assertSame( array( true, false ), $wpdb->suppress_errors_calls );
	}

	public function test_marks_a_changed_post_issuance_resend_for_review_without_new_routing(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->insert_result = false;
		$wpdb->row = array( 'id' => 91, 'payload_hash' => hash( 'sha256', 'old' ), 'certificate_status' => 'succeeded' );

		$result = ( new Alynt_ClassMarker_Bridge_Event_Repository() )->insert_or_get( 'classmarker:link:123', array( 'payload_type' => 'link', 'warning_codes' => array( 'fallback_name' ) ), hash( 'sha256', 'new' ), array( 'route_id' => 'new-route', 'revision' => 2 ) );

		self::assertTrue( $result['duplicate'] );
		self::assertTrue( $result['changed'] );
		self::assertTrue( $result['after_issuance'] );
		self::assertCount( 1, $wpdb->queries );
		self::assertStringContainsString( "overall_status = 'review_required'", $wpdb->queries[0] );
		self::assertStringNotContainsString( 'route_json', $wpdb->queries[0] );
	}

	public function test_lease_claim_is_atomic_and_release_clears_the_lock(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$repository = new Alynt_ClassMarker_Bridge_Event_Repository();

		self::assertTrue( $repository->acquire_lease( 91, 300 ) );
		self::assertStringContainsString( 'locked_until IS NULL OR locked_until <', $wpdb->queries[0] );
		$wpdb->query_result = 0;
		self::assertFalse( $repository->acquire_lease( 91, 300 ) );

		$repository->release_lease( 91 );
		self::assertSame( null, $wpdb->update_data['locked_until'] );
		self::assertSame( 91, $wpdb->update_where['id'] );
	}

	public function test_document_number_reservation_uses_the_atomic_sequence_and_never_reuses_existing(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row = array( 'id' => 91, 'document_number' => 402 );
		$repository = new Alynt_ClassMarker_Bridge_Event_Repository();
		self::assertSame( 402, $repository->reserve_document_number( 91, 317 ) );
		self::assertSame( array(), $wpdb->queries );

		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row = array( 'id' => 91, 'document_number' => null );
		$wpdb->last_insert_id = 318;
		self::assertSame( 318, $repository->reserve_document_number( 91, 317 ) );
		self::assertCount( 2, $wpdb->queries );
		self::assertStringContainsString( 'LAST_INSERT_ID(last_value + 1)', $wpdb->queries[0] );
		self::assertStringContainsString( 'document_number IS NULL', $wpdb->queries[1] );
	}

	public function test_manual_retry_audit_fields_are_persisted_as_allowed_event_data(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();

		self::assertTrue(
			( new Alynt_ClassMarker_Bridge_Event_Repository() )->update(
				91,
				array(
					'last_manual_retry_user_id' => 12,
					'last_manual_retry_at'      => '2026-07-21 12:00:00',
				)
			)
		);
		self::assertSame( 12, $wpdb->update_data['last_manual_retry_user_id'] );
		self::assertSame( '2026-07-21 12:00:00', $wpdb->update_data['last_manual_retry_at'] );
	}

	public function test_event_listing_and_count_share_allowlisted_status_and_identifier_filters(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->results = array();
		$wpdb->last_insert_id = 7;
		$repository = new Alynt_ClassMarker_Bridge_Event_Query_Repository();

		self::assertSame( array(), $repository->list_events( 2, 25, 'completed', 'link:990003' ) );
		self::assertStringContainsString( 'overall_status =', $wpdb->last_prepared_query );
		self::assertStringContainsString( 'external_event_key LIKE', $wpdb->last_prepared_query );
		self::assertStringContainsString( 'LIMIT 25 OFFSET 25', $wpdb->last_prepared_query );
		self::assertStringNotContainsString( 'normalized_json', $wpdb->last_prepared_query );
		self::assertSame( 7, $repository->count_events( 'completed', 'link:990003' ) );
		self::assertStringContainsString( 'SELECT COUNT(*)', $wpdb->last_prepared_query );
	}

	public function test_manual_retry_lookup_excludes_event_payload_snapshots(): void {
		global $wpdb;
		$wpdb = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row = array(
			'id'                   => 91,
			'certificate_status'   => 'failed_retryable',
			'student_email_status' => 'succeeded',
			'admin_email_status'   => 'succeeded',
			'infinity_status'      => 'failed_retryable',
		);

		$state = ( new Alynt_ClassMarker_Bridge_Event_Query_Repository() )->get_retry_state( 91 );

		self::assertSame( $wpdb->row, $state );
		self::assertStringContainsString( 'certificate_status', $wpdb->last_row_query );
		self::assertStringNotContainsString( 'normalized_json', $wpdb->last_row_query );
		self::assertStringNotContainsString( 'route_json', $wpdb->last_row_query );
	}

	public function test_health_summary_uses_only_aggregate_fields(): void {
		global $wpdb;
		$wpdb          = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$wpdb->row     = array(
			'total_events'          => '12',
			'retryable_event_count' => '2',
			'last_event_at'         => '2026-07-21 11:00:00',
			'next_retry_at'         => '2026-07-21 12:15:00',
		);
		$wpdb->results = array(
			array( 'overall_status' => 'completed', 'total' => '10' ),
			array( 'overall_status' => 'partially_completed', 'total' => '2' ),
		);

		$summary = ( new Alynt_ClassMarker_Bridge_Event_Health_Repository() )->health_summary();

		self::assertSame( 12, $summary['total_events'] );
		self::assertSame( 2, $summary['retryable_event_count'] );
		self::assertSame( array( 'completed' => 10, 'partially_completed' => 2 ), $summary['status_counts'] );
		self::assertStringContainsString( 'COUNT(*) AS total_events', $wpdb->last_row_query );
		self::assertStringNotContainsString( 'external_event_key', $wpdb->last_row_query );
		self::assertStringNotContainsString( 'normalized_json', $wpdb->last_row_query );
	}
}
