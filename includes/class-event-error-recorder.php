<?php
/**
 * Applies terminal/retryable stage errors and bounded retry state.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Applies terminal/retryable stage errors and bounded retry state.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Event_Error_Recorder {
	/**
	 * Record the supplied event-stage outcome.
	 *
	 * @since 0.1.0
	 *
	 * @param Alynt_ClassMarker_Bridge_Event_Repository $repository Event repository service.
	 * @param int $event_id Stored bridge event ID.
	 * @param string $stage Event stage name.
	 * @param \WP_Error $error Stage error to record.
	 * @return void No return value.
	 */
	public function record( Alynt_ClassMarker_Bridge_Event_Repository $repository, int $event_id, string $stage, \WP_Error $error ): void {
		$data      = $error->get_error_data();
		$retryable = is_array( $data ) && ! empty( $data['retryable'] );
		$repository->set_stage(
			$event_id,
			$stage,
			$retryable ? 'failed_retryable' : 'failed_terminal',
			array(
				'code'    => $error->get_error_code(),
				'message' => $error->get_error_message(),
			)
		);
		$repository->update_status( $event_id, $retryable ? 'partially_completed' : 'failed_terminal' );
		if ( ! $retryable ) {
			return;
		}
		$event    = $repository->get( $event_id );
		$attempts = is_array( $event ) ? json_decode( (string) $event['stage_attempts'], true ) : array();
		$attempt  = is_array( $attempts ) ? absint( $attempts[ $stage ] ?? 1 ) : 1;
		if ( $attempt < Alynt_ClassMarker_Bridge_Event_Processor::MAX_RETRY_ATTEMPTS && ( new Alynt_ClassMarker_Bridge_Event_Processor() )->enqueue_retry( $event_id, $stage, $attempt ) ) {
			$next_retry = time() + min( 3600, (int) ( 60 * pow( 2, max( 0, $attempt - 1 ) ) ) );
			$repository->update( $event_id, array( 'next_retry_at' => gmdate( 'Y-m-d H:i:s', $next_retry ) ) );
		} elseif ( $attempt >= Alynt_ClassMarker_Bridge_Event_Processor::MAX_RETRY_ATTEMPTS ) {
			$repository->set_stage(
				$event_id,
				$stage,
				'failed_terminal',
				array(
					'code'    => 'acmb_retry_exhausted',
					'message' => __( 'The retry limit was reached.', 'alynt-classmarker-bridge' ),
				)
			);
			$repository->update_status( $event_id, 'failed_terminal' );
		}
	}
}
