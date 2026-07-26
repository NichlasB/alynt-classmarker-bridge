<?php
/**
 * Plugin activation and dependency validation.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );
namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-database.php';

/**
 * Plugin activation and dependency validation.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Activator {
	/**
	 * Validate dependencies and initialize persistent plugin state.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public static function activate(): void {
		if ( ! self::dependencies_met() ) {
			deactivate_plugins( plugin_basename( ALYNT_CLASSMARKER_BRIDGE_DIR . 'alynt-classmarker-bridge.php' ) );
			wp_die( esc_html__( 'Alynt ClassMarker Bridge requires Alynt Certificate Generator 0.3.0 or later and Action Scheduler before activation.', 'alynt-classmarker-bridge' ) );
		}
		if ( false === get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, false ) ) {
			add_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() );
		}
		Alynt_ClassMarker_Bridge_Database::migrate();
	}

	/**
	 * Determine whether the required runtime dependencies are available.
	 *
	 * @since 0.1.0
	 * @return bool Whether the operation succeeded.
	 */
	public static function dependencies_met(): bool {
		return defined( 'ALYNT_CERTIFICATE_GENERATOR_VERSION' ) && version_compare( ALYNT_CERTIFICATE_GENERATOR_VERSION, '0.3.0', '>=' ) && function_exists( 'as_enqueue_async_action' );
	}
}
