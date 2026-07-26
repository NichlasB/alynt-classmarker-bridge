<?php
/**
 * Bounded redacted event-list queries for administrators.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Bounded redacted event-list queries for administrators.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Event_Query_Repository {
	/**
	 * Return only the stage state needed to authorize a manual retry.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @return ?array Method result.
	 */
	public function get_retry_state( int $event_id ): ?array {
		global $wpdb;
		$table = Alynt_ClassMarker_Bridge_Database::get_event_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, certificate_status, student_email_status, admin_email_status, infinity_status FROM {$table} WHERE id = %d", $event_id ), ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Return a bounded redacted administrator event list.
	 *
	 * @since 0.1.0
	 *
	 * @param int $page One-based result page.
	 * @param int $per_page Maximum events per page.
	 * @param string $status Event or stage status.
	 * @param string $search Optional operational-identifier search.
	 * @return array<int,array<string,mixed>> Method result.
	 */
	public function list_events( int $page = 1, int $per_page = 25, string $status = '', string $search = '' ): array {
		global $wpdb;
		$table  = Alynt_ClassMarker_Bridge_Database::get_event_table();
		$page   = max( 1, $page );
		$limit  = min( 100, max( 1, $per_page ) );
		$offset = ( $page - 1 ) * $limit;
		$filter = $this->event_filter( $status, $search );
		$args   = array_merge( $filter['args'], array( $limit, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name and filter SQL are internally generated; values are prepared below.
		$sql = "SELECT id, external_event_key, overall_status, certificate_status, student_email_status, admin_email_status, infinity_status, created_at, updated_at, last_error_code, last_manual_retry_user_id, last_manual_retry_at FROM {$table}{$filter['sql']} ORDER BY id DESC LIMIT %d OFFSET %d";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL structure is internally generated and values use placeholders.
		$query = $wpdb->prepare( $sql, ...$args );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared immediately above.
		$rows = $wpdb->get_results( $query, ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Count events matching the administrator list filters.
	 *
	 * @since 0.1.0
	 *
	 * @param string $status Event or stage status.
	 * @param string $search Optional operational-identifier search.
	 * @return int Method result.
	 */
	public function count_events( string $status = '', string $search = '' ): int {
		global $wpdb;
		$table  = Alynt_ClassMarker_Bridge_Database::get_event_table();
		$filter = $this->event_filter( $status, $search );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name and filter SQL are internally generated.
		$sql = "SELECT COUNT(*) FROM {$table}{$filter['sql']}";
		if ( ! empty( $filter['args'] ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- SQL structure is internally generated and values use placeholders.
			$sql = $wpdb->prepare( $sql, ...$filter['args'] );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is internally generated and prepared when it has values.
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Return the allowlisted overall event statuses.
	 *
	 * @since 0.1.0
	 * @return string[] Method result.
	 */
	public function overall_statuses(): array {
		return ( new Alynt_ClassMarker_Bridge_Event_Repository() )->overall_statuses();
	}

	/** @return array{sql:string,args:array<int, int|string>} */
	private function event_filter( string $status, string $search ): array {
		global $wpdb;
		$conditions = array();
		$args       = array();
		if ( '' !== $status && in_array( $status, $this->overall_statuses(), true ) ) {
			$conditions[] = 'overall_status = %s';
			$args[]       = $status;
		}
		$search = substr( sanitize_text_field( $search ), 0, 191 );
		if ( '' !== $search ) {
			$conditions[] = 'external_event_key LIKE %s';
			$args[]       = '%' . $wpdb->esc_like( $search ) . '%';
		}
		return array(
			'sql'  => empty( $conditions ) ? '' : ' WHERE ' . implode( ' AND ', $conditions ),
			'args' => $args,
		);
	}
}
