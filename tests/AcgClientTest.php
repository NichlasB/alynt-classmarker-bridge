<?php
declare( strict_types=1 );

namespace Alynt\CertificateGenerator {
	function alynt_certificate_generator_generate( array $request ): array {
		$GLOBALS['acmb_test_acg_generate_request'] = $request;
		if ( ! empty( $GLOBALS['acmb_test_acg_throw'] ) ) {
			throw new \RuntimeException( 'Simulated ACG exception.' );
		}
		return $GLOBALS['acmb_test_acg_generate_result'] ?? array( 'log_id' => 100, 'certificate_id' => 'certificate-1', 'notifications' => array() );
	}

	function alynt_certificate_generator_retry_notifications( array $request ): array {
		$GLOBALS['acmb_test_acg_retry_request'] = $request;
		return $GLOBALS['acmb_test_acg_retry_result'] ?? array( 'log_id' => 100, 'notifications' => array() );
	}
}

namespace {
	use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Acg_Client;
	use PHPUnit\Framework\TestCase;

	final class AcgClientTest extends TestCase {
		protected function setUp(): void {
			$GLOBALS['acmb_test_acg_throw']           = false;
			$GLOBALS['acmb_test_acg_generate_result'] = null;
			$GLOBALS['acmb_test_acg_retry_result']    = null;
		}

		public function test_generation_uses_the_acg_facade_with_the_canonical_event_context(): void {
			$GLOBALS['acmb_test_acg_generate_request'] = array();
			$result = ( new Alynt_ClassMarker_Bridge_Acg_Client() )->generate(
				array( 'external_event_key' => 'classmarker:link:123', 'time_finished' => 1700000010 ),
				array( 'template_id' => 7, 'student_email_template_id' => 8, 'admin_email_template_id' => 9 ),
				array( 'student_name' => 'Ada Lovelace' ),
				array( 'student_email' => 'ada@example.test', 'admin_recipient' => 'admin@example.test' )
			);

			self::assertSame( 'certificate-1', $result['certificate_id'] );
			$request = $GLOBALS['acmb_test_acg_generate_request'];
			self::assertSame( 7, $request['template_id'] );
			self::assertSame( array( 8, 9 ), $request['notification_template_ids'] );
			self::assertSame( 'classmarker:link:123', $request['context']['external_event_key'] );
			self::assertSame( 'classmarker', $request['context']['source'] );
			self::assertSame( array( 'student_name' => 'Ada Lovelace' ), $request['variables'] );
		}

		public function test_generation_keeps_certificate_variables_out_of_email_only_context(): void {
			$GLOBALS['acmb_test_acg_generate_request'] = array();
			( new Alynt_ClassMarker_Bridge_Acg_Client() )->generate(
				array(
					'external_event_key' => 'classmarker:link:124',
					'time_finished'      => 1700000010,
				),
				array(
					'template_id'               => 7,
					'student_email_template_id' => 8,
					'admin_email_template_id'   => 9,
				),
				array(
					'student_name' => 'Ada Lovelace',
					'course_title' => 'Clinical Herbology',
				),
				array(
					'student_email' => 'ada@example.test',
					'course_title'  => 'Clinical Herbology',
				)
			);

			$request = $GLOBALS['acmb_test_acg_generate_request'];
			self::assertSame( array( 'student_email' => 'ada@example.test' ), $request['email_context'] );
		}

		public function test_notification_retry_does_not_request_certificate_regeneration(): void {
			$GLOBALS['acmb_test_acg_retry_request'] = array();
			( new Alynt_ClassMarker_Bridge_Acg_Client() )->retry_notification(
				array( 'acg_log_id' => 100, 'external_event_key' => 'classmarker:link:123', 'time_finished' => 1700000010 ),
				8
			);

			$request = $GLOBALS['acmb_test_acg_retry_request'];
			self::assertSame( 100, $request['log_id'] );
			self::assertSame( array( 8 ), $request['notification_template_ids'] );
			self::assertArrayNotHasKey( 'template_id', $request );
			self::assertSame( 'classmarker:link:123', $request['context']['external_event_key'] );
		}

		public function test_generation_rejects_a_malformed_dependency_response(): void {
			$GLOBALS['acmb_test_acg_generate_result'] = array( 'log_id' => 100 );
			$result = ( new Alynt_ClassMarker_Bridge_Acg_Client() )->generate(
				array( 'external_event_key' => 'classmarker:link:123', 'time_finished' => 1700000010 ),
				array( 'template_id' => 7, 'student_email_template_id' => 8, 'admin_email_template_id' => 9 ),
				array(),
				array()
			);

			self::assertInstanceOf( \WP_Error::class, $result );
			self::assertSame( 'acmb_acg_response_invalid', $result->get_error_code() );
			self::assertFalse( $result->get_error_data()['retryable'] );
		}

		public function test_generation_converts_an_unexpected_dependency_exception_to_a_retryable_error(): void {
			$GLOBALS['acmb_test_acg_throw'] = true;
			$result = ( new Alynt_ClassMarker_Bridge_Acg_Client() )->generate(
				array( 'external_event_key' => 'classmarker:link:123', 'time_finished' => 1700000010 ),
				array( 'template_id' => 7, 'student_email_template_id' => 8, 'admin_email_template_id' => 9 ),
				array(),
				array()
			);

			self::assertInstanceOf( \WP_Error::class, $result );
			self::assertSame( 'acmb_acg_unexpected_failure', $result->get_error_code() );
			self::assertTrue( $result->get_error_data()['retryable'] );
		}

		public function test_notification_retry_rejects_a_malformed_dependency_response(): void {
			$GLOBALS['acmb_test_acg_retry_result'] = array( 'log_id' => 100 );
			$result = ( new Alynt_ClassMarker_Bridge_Acg_Client() )->retry_notification(
				array( 'acg_log_id' => 100, 'external_event_key' => 'classmarker:link:123', 'time_finished' => 1700000010 ),
				8
			);

			self::assertInstanceOf( \WP_Error::class, $result );
			self::assertSame( 'acmb_acg_response_invalid', $result->get_error_code() );
		}
	}
}
