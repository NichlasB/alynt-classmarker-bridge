<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Eligibility_Evaluator;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Infinity_Client;
use PHPUnit\Framework\TestCase;

final class EligibilityAndInfinityTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['acmb_test_http_throw'] = false;
	}

	public function test_requires_complete_grading_and_uses_an_inclusive_threshold(): void {
		$evaluator = new Alynt_ClassMarker_Bridge_Eligibility_Evaluator();
		$route = array( 'threshold' => 80 );
		self::assertSame( 'awaiting_grading', $evaluator->evaluate( array( 'requires_grading' => 'yes', 'percentage' => 100 ), $route, false ) );
		self::assertSame( 'not_qualified', $evaluator->evaluate( array( 'requires_grading' => 'no', 'percentage' => 79.9 ), $route, false ) );
		self::assertSame( 'qualified', $evaluator->evaluate( array( 'requires_grading' => 'no', 'percentage' => 80.0 ), $route, false ) );
		self::assertSame( 'qualified', $evaluator->evaluate( array( 'requires_grading' => 'no', 'percentage' => 100.0 ), $route, false ) );
		self::assertSame( 'review_required', $evaluator->evaluate( array( 'requires_grading' => 'no', 'percentage' => 79.9 ), $route, true ) );
	}

	public function test_infinity_sync_stops_before_network_when_mapping_or_token_is_missing(): void {
		$client = new Alynt_ClassMarker_Bridge_Infinity_Client();
		$event = array();
		$data = array( 'certificate_name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'percentage' => 80, 'time_finished' => 1700000010 );
		$route = array( 'infinity_folder_id' => 'folder' );
		$result = $client->sync( $event, $data, $route, array( 'infinity_attributes' => array() ) );
		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_infinity_mapping_invalid', $result->get_error_code() );
		$settings = array( 'infinity_workspace_id' => '7988', 'infinity_board_id' => 'board', 'infinity_api_version' => '2.1.0', 'infinity_attributes' => array( 'student_name' => 'a', 'student_email' => 'b', 'student_notes' => 'c', 'score' => 'd', 'completed' => 'e', 'got_digital_certificate' => 'f', 'got_digital_certificate_yes_label' => 'g' ) );
		$result = $client->sync( $event, $data, $route, $settings );
		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_infinity_token_missing', $result->get_error_code() );
	}

	public function test_infinity_creates_a_missing_item_with_the_expected_safe_values(): void {
		$GLOBALS['acmb_test_http_requests'] = array();
		$GLOBALS['acmb_test_http_responses'] = array(
			array( 'code' => 200, 'body' => '[]' ),
			array( 'code' => 201, 'body' => '{"id":"item-123"}' ),
		);
		$client = new Alynt_ClassMarker_Bridge_Infinity_Client( 'test-token' );
		$result = $client->sync( array(), $this->data(), array( 'infinity_folder_id' => 'folder-1' ), $this->settings() );

		self::assertSame( array( 'item_id' => 'item-123', 'operation' => 'created' ), $result );
		self::assertCount( 2, $GLOBALS['acmb_test_http_requests'] );
		self::assertStringContainsString( '/workspaces/7988/boards/board/items?', $GLOBALS['acmb_test_http_requests'][0]['url'] );
		self::assertSame( 'POST', $GLOBALS['acmb_test_http_requests'][1]['arguments']['method'] );
		$body = json_decode( $GLOBALS['acmb_test_http_requests'][1]['arguments']['body'], true );
		self::assertSame( 'folder-1', $body['folder_id'] );
		self::assertContains( array( 'attribute_id' => 'notes', 'data' => 'Manual update needed' ), $body['values'] );
		self::assertContains( array( 'attribute_id' => 'certificate', 'data' => array( 'yes' ) ), $body['values'] );
	}

	public function test_infinity_marks_rate_limited_update_as_retryable(): void {
		$GLOBALS['acmb_test_http_requests'] = array();
		$GLOBALS['acmb_test_http_responses'] = array( array( 'code' => 429, 'body' => '{"error":"rate_limited"}' ) );
		$client = new Alynt_ClassMarker_Bridge_Infinity_Client( 'test-token' );
		$result = $client->sync( array( 'infinity_item_id' => 'item-123' ), $this->data(), array( 'infinity_folder_id' => 'folder-1' ), $this->settings() );

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_infinity_http_429', $result->get_error_code() );
		self::assertTrue( $result->get_error_data()['retryable'] );
		self::assertCount( 1, $GLOBALS['acmb_test_http_requests'] );
		self::assertSame( 'PUT', $GLOBALS['acmb_test_http_requests'][0]['arguments']['method'] );
	}

	public function test_infinity_uses_the_provider_cursor_for_a_full_page_of_results(): void {
		$first_page = array();
		for ( $index = 0; $index < 100; ++$index ) {
			$first_page[] = array(
				'id'     => 'item-' . $index,
				'values' => array( array( 'attribute_id' => 'email', 'data' => 'other-' . $index . '@example.test' ) ),
			);
		}
		$GLOBALS['acmb_test_http_requests']  = array();
		$GLOBALS['acmb_test_http_responses'] = array(
			array( 'code' => 200, 'body' => wp_json_encode( array( 'has_more' => true, 'after' => 'opaque-next-page', 'data' => $first_page ) ) ),
			array( 'code' => 200, 'body' => wp_json_encode( array( 'has_more' => false, 'data' => array( array( 'id' => 'matched-item', 'values' => array( array( 'attribute_id' => 'email', 'data' => 'ada@example.test' ) ) ) ) ) ) ),
			array( 'code' => 200, 'body' => '{}' ),
		);
		$client = new Alynt_ClassMarker_Bridge_Infinity_Client( 'test-token' );
		$result = $client->sync( array(), $this->data(), array( 'infinity_folder_id' => 'folder-1' ), $this->settings() );

		self::assertSame( array( 'item_id' => 'matched-item', 'operation' => 'updated' ), $result );
		self::assertStringContainsString( 'after=opaque-next-page', $GLOBALS['acmb_test_http_requests'][1]['url'] );
		self::assertSame( 'PUT', $GLOBALS['acmb_test_http_requests'][2]['arguments']['method'] );
	}

	public function test_infinity_transport_exception_is_retryable(): void {
		$GLOBALS['acmb_test_http_requests'] = array();
		$GLOBALS['acmb_test_http_throw']    = true;
		$result = ( new Alynt_ClassMarker_Bridge_Infinity_Client( 'test-token' ) )->sync( array( 'infinity_item_id' => 'item-123' ), $this->data(), array( 'infinity_folder_id' => 'folder-1' ), $this->settings() );

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_infinity_transport_failed', $result->get_error_code() );
		self::assertTrue( $result->get_error_data()['retryable'] );
	}

	public function test_infinity_search_fails_closed_at_the_pagination_limit(): void {
		$GLOBALS['acmb_test_http_requests']  = array();
		$GLOBALS['acmb_test_http_responses'] = array();
		for ( $page = 0; $page < 100; ++$page ) {
			$GLOBALS['acmb_test_http_responses'][] = array( 'code' => 200, 'body' => wp_json_encode( array( 'has_more' => true, 'after' => 'page-' . ( $page + 1 ), 'data' => array() ) ) );
		}
		$result = ( new Alynt_ClassMarker_Bridge_Infinity_Client( 'test-token' ) )->sync( array(), $this->data(), array( 'infinity_folder_id' => 'folder-1' ), $this->settings() );

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_infinity_search_limit_exceeded', $result->get_error_code() );
		self::assertFalse( $result->get_error_data()['retryable'] );
		self::assertCount( 100, $GLOBALS['acmb_test_http_requests'] );
	}

	public function test_infinity_rejects_malformed_success_json_without_a_write_request(): void {
		$GLOBALS['acmb_test_http_requests']  = array();
		$GLOBALS['acmb_test_http_responses'] = array( array( 'code' => 200, 'body' => '{' ) );
		$result = ( new Alynt_ClassMarker_Bridge_Infinity_Client( 'test-token' ) )->sync( array(), $this->data(), array( 'infinity_folder_id' => 'folder-1' ), $this->settings() );

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_infinity_http_200', $result->get_error_code() );
		self::assertFalse( $result->get_error_data()['retryable'] );
		self::assertCount( 1, $GLOBALS['acmb_test_http_requests'] );
	}

	public function test_infinity_rejects_ambiguous_email_matches_across_pages(): void {
		$match = array( 'values' => array( array( 'attribute_id' => 'email', 'data' => 'ada@example.test' ) ) );
		$GLOBALS['acmb_test_http_requests']  = array();
		$GLOBALS['acmb_test_http_responses'] = array(
			array( 'code' => 200, 'body' => wp_json_encode( array( 'has_more' => true, 'after' => 'page-2', 'data' => array( array_merge( array( 'id' => 'one' ), $match ) ) ) ) ),
			array( 'code' => 200, 'body' => wp_json_encode( array( 'has_more' => false, 'data' => array( array_merge( array( 'id' => 'two' ), $match ) ) ) ) ),
		);
		$result = ( new Alynt_ClassMarker_Bridge_Infinity_Client( 'test-token' ) )->sync( array(), $this->data(), array( 'infinity_folder_id' => 'folder-1' ), $this->settings() );

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_infinity_email_ambiguous', $result->get_error_code() );
		self::assertCount( 2, $GLOBALS['acmb_test_http_requests'] );
		self::assertSame( 'GET', $GLOBALS['acmb_test_http_requests'][1]['arguments']['method'] );
	}

	/** @return array<string, mixed> */
	private function data(): array {
		return array( 'certificate_name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'percentage' => 80, 'time_finished' => 1700000010 );
	}

	/** @return array<string, mixed> */
	private function settings(): array {
		return array(
			'infinity_workspace_id' => '7988',
			'infinity_board_id' => 'board',
			'infinity_api_version' => '2.1.0',
			'infinity_attributes' => array( 'student_name' => 'name', 'student_email' => 'email', 'student_notes' => 'notes', 'score' => 'score', 'completed' => 'completed', 'got_digital_certificate' => 'certificate', 'got_digital_certificate_yes_label' => 'yes' ),
		);
	}
}
