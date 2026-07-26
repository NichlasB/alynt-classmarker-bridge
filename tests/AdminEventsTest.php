<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Admin_Events;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Rest_Api;
use PHPUnit\Framework\TestCase;

final class AdminEventsTest extends TestCase {
	/**
	 * @dataProvider retry_notice_provider
	 */
	public function test_manual_retry_outcomes_have_safe_actionable_notices( string $outcome, string $notice_class, string $message ): void {
		$admin  = new Alynt_ClassMarker_Bridge_Admin_Events();
		$method = new ReflectionMethod( $admin, 'retry_notice' );
		$notice = $method->invoke( $admin, $outcome );

		self::assertSame( $notice_class, $notice['class'] );
		self::assertSame( $message, $notice['message'] );
	}

	public static function retry_notice_provider(): array {
		return array(
			'queued'            => array( 'queued', 'notice-success', 'The bridge stage retry was queued.' ),
			'queue unavailable' => array( 'queue_unavailable', 'notice-error', 'The bridge stage retry could not be queued. Confirm that Action Scheduler is available, then try again.' ),
			'invalid'           => array( 'invalid', 'notice-warning', 'That bridge stage is no longer eligible for a manual retry. Refresh the event status before trying again.' ),
		);
	}

	public function test_unknown_retry_outcomes_are_not_rendered(): void {
		$admin  = new Alynt_ClassMarker_Bridge_Admin_Events();
		$method = new ReflectionMethod( $admin, 'retry_notice' );

		self::assertNull( $method->invoke( $admin, 'unexpected' ) );
	}

	public function test_received_duplicate_is_requeued_after_a_transient_queue_failure(): void {
		$api    = new Alynt_ClassMarker_Bridge_Rest_Api();
		$method = new ReflectionMethod( $api, 'should_enqueue' );

		self::assertTrue(
			$method->invoke(
				$api,
				array(
					'duplicate'      => true,
					'changed'        => false,
					'overall_status' => 'received',
				)
			)
		);
		self::assertFalse(
			$method->invoke(
				$api,
				array(
					'duplicate'      => true,
					'changed'        => false,
					'overall_status' => 'queued',
				)
			)
		);
		self::assertTrue(
			$method->invoke(
				$api,
				array(
					'duplicate' => false,
					'changed'   => false,
				)
			)
		);
	}

	public function test_retry_controls_use_translatable_stage_labels(): void {
		$admin  = new Alynt_ClassMarker_Bridge_Admin_Events();
		$method = new ReflectionMethod( $admin, 'stage_label' );

		self::assertSame( 'certificate', $method->invoke( $admin, 'certificate' ) );
		self::assertSame( 'student email', $method->invoke( $admin, 'student_email' ) );
		self::assertSame( 'administrator email', $method->invoke( $admin, 'admin_email' ) );
		self::assertSame( 'Infinity synchronization', $method->invoke( $admin, 'infinity' ) );
	}

	public function test_event_stage_summary_names_each_status_for_assistive_technology(): void {
		$admin  = new Alynt_ClassMarker_Bridge_Admin_Events();
		$method = new ReflectionMethod( $admin, 'stage_summary' );
		$summary = $method->invoke(
			$admin,
			array(
				'certificate_status'   => 'succeeded',
				'student_email_status' => 'failed_retryable',
				'admin_email_status'   => 'pending',
				'infinity_status'      => 'not_applicable',
			)
		);

		self::assertSame( 'Certificate: Succeeded; Student email: Retryable failure; Administrator email: Pending; Infinity synchronization: Not applicable', $summary );
	}
}
