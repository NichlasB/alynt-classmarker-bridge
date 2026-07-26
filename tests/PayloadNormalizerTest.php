<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Payload_Normalizer;
use PHPUnit\Framework\TestCase;

final class PayloadNormalizerTest extends TestCase {
	public function test_normalizes_allowlisted_link_result_and_uses_name_fallback(): void {
		$payload = array( 'payload_type' => 'single_user_test_results_link', 'test' => array( 'test_id' => 25 ), 'link' => array( 'link_id' => 44 ), 'result' => array( 'link_result_id' => 100, 'first' => 'Ada', 'last' => 'Lovelace', 'email' => 'ada@example.test', 'percentage' => '80.0', 'requires_grading' => 'no', 'time_started' => 1700000000, 'time_finished' => 1700000010 ) );
		$result = ( new Alynt_ClassMarker_Bridge_Payload_Normalizer() )->normalize( $payload );
		self::assertFalse( is_wp_error( $result ) );
		self::assertSame( 'Ada Lovelace', $result['certificate_name'] );
		self::assertSame( array( 'certificate_name_fallback' ), $result['warning_codes'] );
		self::assertSame( 'classmarker:link:100', ( new Alynt_ClassMarker_Bridge_Payload_Normalizer() )->event_key( $result ) );
	}

	public function test_rejects_out_of_range_score(): void {
		$payload = array( 'payload_type' => 'single_user_test_results_link', 'test' => array( 'test_id' => 25 ), 'link' => array( 'link_id' => 44 ), 'result' => array( 'link_result_id' => 100, 'first' => 'Ada', 'email' => 'ada@example.test', 'percentage' => '100.1', 'requires_grading' => 'no', 'time_started' => 1700000000, 'time_finished' => 1700000010 ) );
		self::assertInstanceOf( WP_Error::class, ( new Alynt_ClassMarker_Bridge_Payload_Normalizer() )->normalize( $payload ) );
	}

	public function test_normalizes_group_identity_without_storing_unallowlisted_payload_fields(): void {
		$payload = array( 'payload_type' => 'single_user_test_results_group', 'test' => array( 'test_id' => 25 ), 'group' => array( 'group_id' => 66 ), 'result' => array( 'user_id' => 'group-user-7', 'first' => 'Grace', 'last' => 'Hopper', 'email' => 'grace@example.test', 'percentage' => 100, 'requires_grading' => 'no', 'time_started' => 1700000000, 'time_finished' => 1700000010, 'extra_info2_answer' => 'Grace Hopper', 'answer_text' => 'must-not-be-retained' ) );
		$result = ( new Alynt_ClassMarker_Bridge_Payload_Normalizer() )->normalize( $payload );
		self::assertFalse( is_wp_error( $result ) );
		self::assertSame( 'classmarker:group:25:66:group-user-7:1700000000', ( new Alynt_ClassMarker_Bridge_Payload_Normalizer() )->event_key( $result ) );
		self::assertArrayNotHasKey( 'answer_text', $result );
	}

	public function test_rejects_group_identity_that_cannot_fit_the_event_key_column(): void {
		$payload = array( 'payload_type' => 'single_user_test_results_group', 'test' => array( 'test_id' => 25 ), 'group' => array( 'group_id' => 66 ), 'result' => array( 'user_id' => str_repeat( 'a', 101 ), 'first' => 'Grace', 'email' => 'grace@example.test', 'percentage' => 100, 'requires_grading' => 'no', 'time_started' => 1700000000, 'time_finished' => 1700000010 ) );

		self::assertInstanceOf( WP_Error::class, ( new Alynt_ClassMarker_Bridge_Payload_Normalizer() )->normalize( $payload ) );
	}
}
