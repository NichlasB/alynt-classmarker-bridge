<?php
/**
 * Resumable bridge-event retention cleanup.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Resumable bridge-event retention cleanup.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Retention_Service {
	public const HOOK = 'alynt_classmarker_bridge_retention_cleanup';

	/**
	 * Schedule a daily cleanup when Action Scheduler is available.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function schedule(): void {
		if ( function_exists( 'as_next_scheduled_action' ) && function_exists( 'as_schedule_recurring_action' ) && false === as_next_scheduled_action( self::HOOK, array(), 'alynt_classmarker_bridge' ) ) {
			as_schedule_recurring_action( time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, self::HOOK, array(), 'alynt_classmarker_bridge' );
		}
	}

	/**
	 * Delete at most 100 terminal events per invocation.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 * @throws \RuntimeException When the bounded database deletion fails.
	 */
	public function cleanup(): void {
		$settings = wp_parse_args( get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ), ( new Alynt_ClassMarker_Bridge_Settings_Schema() )->get_defaults() );
		( new Alynt_ClassMarker_Bridge_Event_Repository() )->delete_expired( (int) $settings['event_retention_days'] );
	}
}
