<?php
/**
 * Plugin deactivation cleanup.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );
namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin deactivation cleanup.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Deactivator {
	/**
	 * Unschedule all bridge background actions.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'alynt_classmarker_bridge_process_event' );
		wp_clear_scheduled_hook( 'alynt_classmarker_bridge_sync_infinity' );
		wp_clear_scheduled_hook( 'alynt_classmarker_bridge_retry_stage' );
		wp_clear_scheduled_hook( 'alynt_classmarker_bridge_retention_cleanup' );
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'alynt_classmarker_bridge_process_event', array(), 'alynt_classmarker_bridge' );
			as_unschedule_all_actions( 'alynt_classmarker_bridge_sync_infinity', array(), 'alynt_classmarker_bridge' );
			as_unschedule_all_actions( 'alynt_classmarker_bridge_retry_stage', array(), 'alynt_classmarker_bridge' );
			as_unschedule_all_actions( 'alynt_classmarker_bridge_retention_cleanup', array(), 'alynt_classmarker_bridge' );
		}
	}
}
