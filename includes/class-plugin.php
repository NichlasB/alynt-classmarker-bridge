<?php
/**
 * Main plugin runtime orchestrator.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );
namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-database.php';
require_once __DIR__ . '/class-settings-schema.php';
require_once __DIR__ . '/class-settings.php';
require_once __DIR__ . '/class-route-validator.php';
require_once __DIR__ . '/class-route-resolver.php';
require_once __DIR__ . '/class-eligibility-evaluator.php';
require_once __DIR__ . '/class-payload-normalizer.php';
require_once __DIR__ . '/class-rest-api.php';
require_once __DIR__ . '/class-event-repository.php';
require_once __DIR__ . '/class-event-query-repository.php';
require_once __DIR__ . '/class-event-health-repository.php';
require_once __DIR__ . '/class-event-processor.php';
require_once __DIR__ . '/class-event-error-recorder.php';
require_once __DIR__ . '/class-event-completion.php';
require_once __DIR__ . '/class-notification-state-recorder.php';
require_once __DIR__ . '/class-infinity-processor.php';
require_once __DIR__ . '/class-acg-client.php';
require_once __DIR__ . '/class-variable-resolver.php';
require_once __DIR__ . '/class-infinity-client.php';
require_once __DIR__ . '/class-retention-service.php';
require_once __DIR__ . '/class-health-report.php';
require_once __DIR__ . '/class-admin-events.php';
require_once __DIR__ . '/class-fixture-runner.php';

/**
 * Main plugin runtime orchestrator.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Plugin {
	/**
	 * Start the plugin service.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function run(): void {
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_notices', array( $this, 'render_dependency_notice' ) );
		if ( did_action( 'plugins_loaded' ) ) {
			$this->register_runtime();
			return;
		}
		add_action( 'plugins_loaded', array( $this, 'register_runtime' ), 20 );
	}

	/**
	 * Load the plugin translations from the packaged languages directory.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'alynt-classmarker-bridge',
			false,
			dirname( plugin_basename( ALYNT_CLASSMARKER_BRIDGE_DIR . 'alynt-classmarker-bridge.php' ) ) . '/languages'
		);
	}

	/**
	 * Register runtime services after ACG has loaded Action Scheduler.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function register_runtime(): void {
		Alynt_ClassMarker_Bridge_Database::maybe_migrate();
		if ( ! $this->dependencies_met() ) {
			return;
		}
		if ( is_admin() ) {
			$settings = new Alynt_ClassMarker_Bridge_Settings();
			add_action( 'admin_init', array( $settings, 'register_settings' ) );
			add_action( 'admin_menu', array( $settings, 'register_page' ) );
			$events = new Alynt_ClassMarker_Bridge_Admin_Events();
			add_action( 'admin_menu', array( $events, 'register' ) );
		}
		add_action( 'rest_api_init', array( new Alynt_ClassMarker_Bridge_Rest_Api(), 'register' ) );
		$processor = new Alynt_ClassMarker_Bridge_Event_Processor();
		add_action( Alynt_ClassMarker_Bridge_Event_Processor::HOOK, array( $processor, 'process' ) );
		add_action( Alynt_ClassMarker_Bridge_Event_Processor::INFINITY_HOOK, array( new Alynt_ClassMarker_Bridge_Infinity_Processor(), 'process' ) );
		add_action( Alynt_ClassMarker_Bridge_Event_Processor::RETRY_HOOK, array( $processor, 'retry_stage' ), 10, 2 );
		$retention = new Alynt_ClassMarker_Bridge_Retention_Service();
		add_action( Alynt_ClassMarker_Bridge_Retention_Service::HOOK, array( $retention, 'cleanup' ) );
		$this->schedule_retention( $retention );
		( new Alynt_ClassMarker_Bridge_Fixture_Runner() )->register();
	}

	/** Schedule retention only after Action Scheduler's data store has initialized. */
	private function schedule_retention( Alynt_ClassMarker_Bridge_Retention_Service $retention ): void {
		if ( did_action( 'action_scheduler_init' ) ) {
			$retention->schedule();
			return;
		}
		add_action( 'action_scheduler_init', array( $retention, 'schedule' ) );
	}

	/**
	 * Render the administrator dependency notice.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function render_dependency_notice(): void {
		if ( $this->dependencies_met() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Alynt ClassMarker Bridge requires Alynt Certificate Generator 0.3.0 or later and Action Scheduler.', 'alynt-classmarker-bridge' ) . '</p></div>';
	}
	private function dependencies_met(): bool {
		return defined( 'ALYNT_CERTIFICATE_GENERATOR_VERSION' ) && version_compare( ALYNT_CERTIFICATE_GENERATOR_VERSION, '0.3.0', '>=' ) && function_exists( 'as_enqueue_async_action' );
	}
}
