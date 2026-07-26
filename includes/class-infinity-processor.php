<?php
/**
 * Action Scheduler handler for isolated Infinity synchronization.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Action Scheduler handler for isolated Infinity synchronization.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Infinity_Processor {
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
		if ( null === $event || 'succeeded' !== (string) $event['certificate_status'] ) {
			return;
		}
		$data  = json_decode( (string) $event['normalized_json'], true );
		$route = json_decode( (string) $event['route_json'], true );
		if ( ! is_array( $data ) || ! is_array( $route ) ) {
			$repository->set_stage(
				$event_id,
				'infinity',
				'failed_terminal',
				array(
					'code'    => 'acmb_infinity_route_snapshot_invalid',
					'message' => __( 'The stored Infinity route snapshot is invalid.', 'alynt-classmarker-bridge' ),
				)
			);
			return;
		}
		if ( ! $repository->acquire_lease( $event_id ) ) {
			return;
		}
		$repository->set_stage( $event_id, 'infinity', 'processing' );
		$settings = wp_parse_args( get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ), ( new Alynt_ClassMarker_Bridge_Settings_Schema() )->get_defaults() );
		$result   = ( new Alynt_ClassMarker_Bridge_Infinity_Client() )->sync( $event, $data, $route, $settings );
		$repository->release_lease( $event_id );
		if ( is_wp_error( $result ) ) {
			( new Alynt_ClassMarker_Bridge_Event_Error_Recorder() )->record( $repository, $event_id, 'infinity', $result );
			return;
		}
		$repository->update(
			$event_id,
			array(
				'infinity_status'  => 'succeeded',
				'infinity_item_id' => (string) $result['item_id'],
			)
		);
		$event = $repository->get( $event_id );
		$repository->update_status( $event_id, Alynt_ClassMarker_Bridge_Event_Completion::all_stages_succeeded( $event ) ? 'completed' : 'partially_completed' );
	}
}
