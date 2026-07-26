<?php
/**
 * Privacy-minimized aggregate bridge health reporting.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Privacy-minimized aggregate bridge health reporting.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Health_Report {
	/**
	 * Whether the administrator explicitly enabled aggregate diagnostics.
	 *
	 * @since 0.1.0
	 * @return bool Whether the operation succeeded.
	 */
	public function is_enabled(): bool {
		$settings = $this->settings();
		return ! empty( $settings['diagnostics_enabled'] );
	}

	/**
	 * Build an allowlisted report containing no event-level or secret data.
	 *
	 * @since 0.1.0
	 * @return array<string,mixed> Method result.
	 */
	public function snapshot(): array {
		$settings         = $this->settings();
		$acg_available    = defined( 'ALYNT_CERTIFICATE_GENERATOR_VERSION' ) && version_compare( (string) ALYNT_CERTIFICATE_GENERATOR_VERSION, '0.3.0', '>=' );
		$scheduler_ready  = function_exists( 'as_enqueue_async_action' ) && function_exists( 'as_next_scheduled_action' ) && function_exists( 'as_schedule_recurring_action' );
		$retention_action = $scheduler_ready ? as_next_scheduled_action( Alynt_ClassMarker_Bridge_Retention_Service::HOOK, array(), 'alynt_classmarker_bridge' ) : false;

		$report                     = array(
			'report_schema'          => 1,
			'generated_at_utc'       => current_time( 'mysql', true ),
			'plugin_version'         => defined( 'ALYNT_CLASSMARKER_BRIDGE_VERSION' ) ? (string) ALYNT_CLASSMARKER_BRIDGE_VERSION : 'unknown',
			'wordpress_version'      => get_bloginfo( 'version' ),
			'php_version'            => PHP_VERSION,
			'storage'                => 'WordPress custom event ledger',
			'retention_days'         => (int) $settings['event_retention_days'],
			'dependencies'           => array(
				'alynt_certificate_generator' => array(
					'available' => $acg_available,
					'version'   => defined( 'ALYNT_CERTIFICATE_GENERATOR_VERSION' ) ? (string) ALYNT_CERTIFICATE_GENERATOR_VERSION : null,
					'severity'  => $acg_available ? 'info' : 'critical',
				),
				'action_scheduler'            => array(
					'available' => $scheduler_ready,
					'severity'  => $scheduler_ready ? 'info' : 'critical',
				),
			),
			'retention_schedule'     => array(
				'scheduled'       => false !== $retention_action,
				'next_action_utc' => is_numeric( $retention_action ) ? gmdate( 'Y-m-d H:i:s', (int) $retention_action ) : null,
				'severity'        => false !== $retention_action ? 'info' : 'warning',
			),
			'aggregate_event_health' => ( new Alynt_ClassMarker_Bridge_Event_Health_Repository() )->health_summary(),
		);
		$report['overall_severity'] = $this->overall_severity( $report );
		return $report;
	}

	/** @return array<string, mixed> */
	private function settings(): array {
		return wp_parse_args(
			get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ),
			( new Alynt_ClassMarker_Bridge_Settings_Schema() )->get_defaults()
		);
	}

	/** @param array<string, mixed> $report */
	private function overall_severity( array $report ): string {
		if ( 'critical' === $report['dependencies']['alynt_certificate_generator']['severity'] || 'critical' === $report['dependencies']['action_scheduler']['severity'] ) {
			return 'critical';
		}
		$counts = $report['aggregate_event_health']['status_counts'];
		if ( ! empty( $counts['failed_terminal'] ) || ! empty( $counts['review_required'] ) ) {
			return 'error';
		}
		if ( ! $report['retention_schedule']['scheduled'] || $report['aggregate_event_health']['retryable_event_count'] > 0 ) {
			return 'warning';
		}
		return 'info';
	}
}
