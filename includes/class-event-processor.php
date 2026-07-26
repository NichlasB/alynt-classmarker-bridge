<?php
/**
 * Asynchronous bridge event processor.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Asynchronous bridge event processor.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Event_Processor {
	public const HOOK               = 'alynt_classmarker_bridge_process_event';
	public const INFINITY_HOOK      = 'alynt_classmarker_bridge_sync_infinity';
	public const RETRY_HOOK         = 'alynt_classmarker_bridge_retry_stage';
	public const MAX_RETRY_ATTEMPTS = 5;

	/**
	 * Queue an accepted event for asynchronous processing.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @return bool Whether the operation succeeded.
	 */
	public function enqueue( int $event_id ): bool {
		return function_exists( 'as_enqueue_async_action' ) && false !== as_enqueue_async_action( self::HOOK, array( 'event_id' => $event_id ), 'alynt_classmarker_bridge' );
	}

	/**
	 * Queue isolated Infinity synchronization for an event.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @return bool Whether the operation succeeded.
	 */
	public function enqueue_infinity( int $event_id ): bool {
		return function_exists( 'as_enqueue_async_action' ) && false !== as_enqueue_async_action( self::INFINITY_HOOK, array( 'event_id' => $event_id ), 'alynt_classmarker_bridge' );
	}

	/**
	 * Schedule a bounded retry for one failed event stage.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @param string $stage Event stage name.
	 * @param int $attempt One-based retry attempt number.
	 * @return bool Whether the operation succeeded.
	 */
	public function enqueue_retry( int $event_id, string $stage, int $attempt ): bool {
		if ( ! function_exists( 'as_schedule_single_action' ) || $attempt > self::MAX_RETRY_ATTEMPTS ) {
			return false;
		}
		$delay = min( 3600, (int) ( 60 * pow( 2, max( 0, $attempt - 1 ) ) ) + wp_rand( 0, 30 ) );
		return false !== as_schedule_single_action(
			time() + $delay,
			self::RETRY_HOOK,
			array(
				'event_id' => $event_id,
				'stage'    => $stage,
			),
			'alynt_classmarker_bridge'
		);
	}

	/**
	 * Process one queued bridge event.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @return void No return value.
	 */
	public function process( int $event_id ): void {
		$repository = new Alynt_ClassMarker_Bridge_Event_Repository();
		$event      = $repository->get( $event_id );
		if ( null === $event ) {
			return;
		}
		$context = $this->prepare_context( $repository, $event_id, $event );
		if ( null === $context ) {
			return;
		}
		$eligibility = ( new Alynt_ClassMarker_Bridge_Eligibility_Evaluator() )->evaluate( $context['data'], $context['route'], 'succeeded' === (string) $event['certificate_status'] );
		if ( 'qualified' !== $eligibility ) {
			$repository->update_status( $event_id, $eligibility );
			return;
		}
		if ( 'succeeded' === (string) $event['certificate_status'] ) {
			// A regrade after issuance is intentionally limited to downstream stages.
			$repository->update(
				$event_id,
				array(
					'overall_status'  => 'partially_completed',
					'infinity_status' => 'pending',
				)
			);
			$this->enqueue_infinity( $event_id );
			return;
		}
		$this->issue_certificate( $repository, $event_id, $event, $context );
	}

	/**
	 * @param array<string, mixed> $event Stored event row.
	 * @return array<string, array<string, mixed>>|null
	 */
	private function prepare_context( Alynt_ClassMarker_Bridge_Event_Repository $repository, int $event_id, array $event ): ?array {
		$data = json_decode( (string) $event['normalized_json'], true );
		if ( ! is_array( $data ) ) {
			$this->fail_event( $repository, $event_id, 'acmb_event_snapshot_invalid', __( 'The stored event snapshot is invalid.', 'alynt-classmarker-bridge' ) );
			return null;
		}
		$settings = wp_parse_args( get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ), ( new Alynt_ClassMarker_Bridge_Settings_Schema() )->get_defaults() );
		$snapshot = json_decode( (string) ( $event['route_json'] ?? '' ), true );
		$route    = is_array( $snapshot ) ? $snapshot : ( new Alynt_ClassMarker_Bridge_Route_Resolver() )->resolve( is_array( $settings['routes'] ?? null ) ? $settings['routes'] : array(), $data );
		if ( null === $route ) {
			$repository->update(
				$event_id,
				array(
					'overall_status'     => 'rejected',
					'last_error_code'    => 'acmb_route_unmapped',
					'last_error_message' => __( 'No enabled ClassMarker route matches this event.', 'alynt-classmarker-bridge' ),
				)
			);
			return null;
		}
		if ( ! is_array( $snapshot ) ) {
			$repository->update(
				$event_id,
				array(
					'route_id'       => $route['route_id'],
					'route_revision' => (int) $route['revision'],
					'route_json'     => wp_json_encode( $route ),
				)
			);
		}
		return array(
			'data'     => $data,
			'route'    => $route,
			'settings' => $settings,
		);
	}

	/**
	 * @param array<string, mixed>                $event Event row.
	 * @param array<string, array<string, mixed>> $context Processing context.
	 */
	private function issue_certificate( Alynt_ClassMarker_Bridge_Event_Repository $repository, int $event_id, array $event, array $context ): void {
		$inputs = $this->issuance_inputs( $repository, $event_id, $context );
		if ( null === $inputs || ! $repository->acquire_lease( $event_id ) ) {
			return;
		}
		$repository->set_stage( $event_id, 'certificate', 'processing' );
		$payload  = array_merge( $event, $context['data'] );
		$resolver = new Alynt_ClassMarker_Bridge_Variable_Resolver();
		$result   = ( new Alynt_ClassMarker_Bridge_Acg_Client() )->generate( $payload, $context['route'], $inputs['variables'], $resolver->email_context( $context['data'], $context['route'], $inputs['admin_recipient'] ) );
		$repository->release_lease( $event_id );
		if ( is_wp_error( $result ) ) {
			( new Alynt_ClassMarker_Bridge_Event_Error_Recorder() )->record( $repository, $event_id, 'certificate', $result );
			return;
		}
		$repository->update(
			$event_id,
			array(
				'overall_status'     => 'partially_completed',
				'certificate_status' => 'succeeded',
				'acg_log_id'         => (int) $result['log_id'],
				'certificate_id'     => (string) $result['certificate_id'],
				'infinity_status'    => 'pending',
			)
		);
		( new Alynt_ClassMarker_Bridge_Notification_State_Recorder() )->record( $repository, $event_id, $context['route'], is_array( $result['notifications'] ?? null ) ? $result['notifications'] : array() );
		if ( ! $this->enqueue_infinity( $event_id ) ) {
			$repository->set_stage(
				$event_id,
				'infinity',
				'failed_retryable',
				array(
					'code'    => 'acmb_infinity_queue_unavailable',
					'message' => __( 'Infinity synchronization could not be queued.', 'alynt-classmarker-bridge' ),
				)
			);
		}
	}

	/**
	 * @param array<string, array<string, mixed>> $context Processing context.
	 * @return array<string, mixed>|null
	 */
	private function issuance_inputs( Alynt_ClassMarker_Bridge_Event_Repository $repository, int $event_id, array $context ): ?array {
		$settings        = $context['settings'];
		$route           = $context['route'];
		$admin_recipient = $this->resolve_admin_recipient( $route, $settings );
		if ( '' === $admin_recipient ) {
			$this->fail_event( $repository, $event_id, 'acmb_admin_recipient_missing', __( 'No administrator recipient is configured for the selected route.', 'alynt-classmarker-bridge' ) );
			return null;
		}
		if ( empty( $settings['seed_confirmed'] ) || null === $settings['document_number_seed'] ) {
			$this->fail_event( $repository, $event_id, 'acmb_sequence_seed_unconfirmed', __( 'The document-number cutover seed has not been confirmed.', 'alynt-classmarker-bridge' ) );
			return null;
		}
		$document_number = $repository->reserve_document_number( $event_id, (int) $settings['document_number_seed'] );
		if ( $document_number < 1 ) {
			$this->fail_event( $repository, $event_id, 'acmb_sequence_reservation_failed', __( 'A document number could not be reserved.', 'alynt-classmarker-bridge' ) );
			return null;
		}
		$variables = ( new Alynt_ClassMarker_Bridge_Variable_Resolver() )->resolve( $context['data'], $route, $document_number );
		if ( is_wp_error( $variables ) ) {
			( new Alynt_ClassMarker_Bridge_Event_Error_Recorder() )->record( $repository, $event_id, 'certificate', $variables );
			return null;
		}
		return array(
			'admin_recipient' => $admin_recipient,
			'variables'       => $variables,
		);
	}

	private function fail_event( Alynt_ClassMarker_Bridge_Event_Repository $repository, int $event_id, string $code, string $message ): void {
		$repository->update(
			$event_id,
			array(
				'overall_status'     => 'failed_terminal',
				'last_error_code'    => $code,
				'last_error_message' => $message,
			)
		);
	}

	/**
	 * Retry one currently retryable event stage.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @param string $stage Event stage name.
	 * @return void No return value.
	 */
	public function retry_stage( int $event_id, string $stage ): void {
		$repository = new Alynt_ClassMarker_Bridge_Event_Repository();
		$event      = $repository->get( $event_id );
		if ( null === $event ) {
			return;
		}
		if ( 'certificate' === $stage && 'failed_retryable' === (string) $event['certificate_status'] ) {
			$this->process( $event_id );
			return;
		}
		if ( 'infinity' === $stage && 'failed_retryable' === (string) $event['infinity_status'] ) {
			( new Alynt_ClassMarker_Bridge_Infinity_Processor() )->process( $event_id );
			return;
		}
		if ( ! in_array( $stage, array( 'student_email', 'admin_email' ), true ) || 'failed_retryable' !== (string) $event[ $stage . '_status' ] ) {
			return;
		}
		$this->retry_notification_stage( $repository, $event_id, $event, $stage );
	}

	/** @param array<string, mixed> $event */
	private function retry_notification_stage( Alynt_ClassMarker_Bridge_Event_Repository $repository, int $event_id, array $event, string $stage ): void {
		$route = json_decode( (string) $event['route_json'], true );
		$data  = json_decode( (string) $event['normalized_json'], true );
		if ( ! is_array( $route ) || ! is_array( $data ) ) {
			$repository->set_stage(
				$event_id,
				$stage,
				'failed_terminal',
				array(
					'code'    => 'acmb_route_snapshot_invalid',
					'message' => __( 'The event route snapshot is invalid.', 'alynt-classmarker-bridge' ),
				)
			);
			return;
		}
		$template_key = 'student_email' === $stage ? 'student_email_template_id' : 'admin_email_template_id';
		if ( ! $repository->acquire_lease( $event_id ) ) {
			return;
		}
		$repository->set_stage( $event_id, $stage, 'processing' );
		$result = ( new Alynt_ClassMarker_Bridge_Acg_Client() )->retry_notification( array_merge( $event, $data ), (int) $route[ $template_key ] );
		$repository->release_lease( $event_id );
		if ( is_wp_error( $result ) ) {
			( new Alynt_ClassMarker_Bridge_Event_Error_Recorder() )->record( $repository, $event_id, $stage, $result );
			return;
		}
		$notification = $result['notifications'][ (int) $route[ $template_key ] ] ?? $result['notifications'][ (string) $route[ $template_key ] ] ?? array( 'status' => 'failed_terminal' );
		$status       = 'sent' === (string) $notification['status'] ? 'succeeded' : ( 'failed_retryable' === (string) $notification['status'] ? 'failed_retryable' : 'failed_terminal' );
		if ( 'succeeded' === $status ) {
			$repository->set_stage( $event_id, $stage, 'succeeded' );
			$repository->update_status( $event_id, Alynt_ClassMarker_Bridge_Event_Completion::all_stages_succeeded( $repository->get( $event_id ) ) ? 'completed' : 'partially_completed' );
			return;
		}

		( new Alynt_ClassMarker_Bridge_Event_Error_Recorder() )->record(
			$repository,
			$event_id,
			$stage,
			new \WP_Error(
				'acmb_notification_' . sanitize_key( (string) $notification['status'] ),
				(string) ( $notification['message'] ?? '' ),
				array( 'retryable' => 'failed_retryable' === $status )
			)
		);
	}

	/**
	 * Resolve the administrator recipient from optional route and global values.
	 *
	 * Older route snapshots and manually seeded staging fixtures may not contain
	 * the optional route key, so both lookups must remain warning-free.
	 *
	 * @param array<string, mixed> $route    Stored route snapshot.
	 * @param array<string, mixed> $settings Bridge settings.
	 */
	private function resolve_admin_recipient( array $route, array $settings ): string {
		$route_recipient = (string) ( $route['admin_recipient'] ?? '' );

		return '' !== $route_recipient ? $route_recipient : (string) ( $settings['admin_recipient'] ?? '' );
	}
}
