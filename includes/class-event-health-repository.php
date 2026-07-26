<?php
/**
 * Aggregate-only event health queries.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregate-only event health queries.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Event_Health_Repository {
	/**
	 * Return aggregate event counts grouped by overall status.
	 *
	 * @since 0.1.0
	 * @return array<string,int> Method result.
	 */
	public function status_counts(): array {
		global $wpdb;
		$table = Alynt_ClassMarker_Bridge_Database::get_event_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$rows   = $wpdb->get_results( "SELECT overall_status, COUNT(*) AS total FROM {$table} GROUP BY overall_status", ARRAY_A );
		$counts = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$counts[ (string) $row['overall_status'] ] = (int) $row['total'];
		}
		return $counts;
	}

	/**
	 * Return aggregate event health without loading event identifiers or payloads.
	 *
	 * @since 0.1.0
	 * @return array<string,int|string|null> Method result.
	 */
	public function health_summary(): array {
		global $wpdb;
		$table = Alynt_ClassMarker_Bridge_Database::get_event_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$sql = "SELECT COUNT(*) AS total_events,
			SUM(CASE WHEN certificate_status = 'failed_retryable' OR student_email_status = 'failed_retryable' OR admin_email_status = 'failed_retryable' OR infinity_status = 'failed_retryable' THEN 1 ELSE 0 END) AS retryable_event_count,
			MAX(created_at) AS last_event_at,
			MIN(next_retry_at) AS next_retry_at
			FROM {$table}";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query contains no values; its table name is internally derived.
		$row = $wpdb->get_row( $sql, ARRAY_A );
		$row = is_array( $row ) ? $row : array();
		return array(
			'total_events'          => (int) ( $row['total_events'] ?? 0 ),
			'status_counts'         => $this->status_counts(),
			'retryable_event_count' => (int) ( $row['retryable_event_count'] ?? 0 ),
			'last_event_at'         => $this->nullable_timestamp( $row['last_event_at'] ?? null ),
			'next_retry_at'         => $this->nullable_timestamp( $row['next_retry_at'] ?? null ),
		);
	}

	/** @param mixed $value */
	private function nullable_timestamp( $value ): ?string {
		return is_string( $value ) && '' !== $value ? $value : null;
	}
}
