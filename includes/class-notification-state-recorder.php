<?php
/**
 * Maps ACG notification outcomes to bridge stage state.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Maps ACG notification outcomes to bridge stage state.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Notification_State_Recorder {
	/**
	 * Record the supplied event-stage outcome.
	 *
	 * @since 0.1.0
	 *
	 * @param Alynt_ClassMarker_Bridge_Event_Repository $repository Event repository service.
	 * @param int $event_id Stored bridge event ID.
	 * @param array $route Validated or captured immutable route.
	 * @param array<mixed> $notifications Method argument.
	 * @return void No return value.
	 */
	public function record( Alynt_ClassMarker_Bridge_Event_Repository $repository, int $event_id, array $route, array $notifications ): void {
		$stages = array(
			'student_email' => (int) $route['student_email_template_id'],
			'admin_email'   => (int) $route['admin_email_template_id'],
		);
		foreach ( $stages as $stage => $template_id ) {
			$outcome = $notifications[ $template_id ] ?? $notifications[ (string) $template_id ] ?? array(
				'status'  => 'failed_terminal',
				'message' => __( 'No notification outcome was returned.', 'alynt-classmarker-bridge' ),
			);
			$status  = 'sent' === (string) $outcome['status'] ? 'succeeded' : ( 'failed_retryable' === (string) $outcome['status'] ? 'failed_retryable' : 'failed_terminal' );
			$repository->set_stage(
				$event_id,
				$stage,
				$status,
				array(
					'code'    => 'succeeded' === $status ? '' : 'acmb_notification_' . sanitize_key( (string) $outcome['status'] ),
					'message' => 'succeeded' === $status ? '' : (string) ( $outcome['message'] ?? '' ),
				)
			);
			if ( 'failed_retryable' === $status ) {
				( new Alynt_ClassMarker_Bridge_Event_Processor() )->enqueue_retry( $event_id, $stage, 1 );
			}
		}
	}
}
