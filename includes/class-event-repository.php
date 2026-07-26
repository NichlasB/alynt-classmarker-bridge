<?php
/**
 * Durable, privacy-minimized webhook inbox and stage state store.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Durable, privacy-minimized webhook inbox and stage state store.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Event_Repository {
	/** @var string[] */
	private const OVERALL_STATUSES = array( 'received', 'rejected', 'awaiting_grading', 'not_qualified', 'queued', 'processing', 'partially_completed', 'completed', 'review_required', 'failed_terminal' );
	/** @var string[] */
	private const STAGE_STATUSES = array( 'not_applicable', 'pending', 'processing', 'succeeded', 'failed_retryable', 'failed_terminal' );

	/**
	 * Retrieve one stored bridge event.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @return ?array Method result.
	 */
	public function get( int $event_id ): ?array {
		global $wpdb;
		$table = Alynt_ClassMarker_Bridge_Database::get_event_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $event_id ), ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	/**
	 * Return the allowlisted overall event statuses.
	 *
	 * @since 0.1.0
	 * @return string[] Method result.
	 */
	public function overall_statuses(): array {
		return self::OVERALL_STATUSES;
	}

	/**
	 * Delete one bounded batch of retention-eligible terminal events.
	 *
	 * @since 0.1.0
	 *
	 * @param int $retention_days Minimum terminal-event age in days.
	 * @param int $limit Maximum number of rows to process.
	 * @return int Method result.
	 */
	public function delete_expired( int $retention_days, int $limit = 100 ): int {
		global $wpdb;
		$table    = Alynt_ClassMarker_Bridge_Database::get_event_table();
		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * max( 30, min( 730, $retention_days ) ) );
		$limit    = min( 500, max( 1, $limit ) );
		$terminal = array( 'rejected', 'awaiting_grading', 'not_qualified', 'completed', 'review_required', 'failed_terminal' );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$query = $wpdb->prepare( "DELETE FROM {$table} WHERE overall_status IN (%s, %s, %s, %s, %s, %s) AND COALESCE(updated_at, created_at) < %s ORDER BY id ASC LIMIT %d", $terminal[0], $terminal[1], $terminal[2], $terminal[3], $terminal[4], $terminal[5], $cutoff, $limit );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared immediately above.
		$result = $wpdb->query( $query );
		if ( false === $result ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- This exception is recorded by Action Scheduler, not rendered as HTML.
			throw new \RuntimeException( __( 'Bridge event retention cleanup could not complete.', 'alynt-classmarker-bridge' ) );
		}
		return (int) $result;
	}

	/**
	 * Update the overall status of a stored event.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @param string $status Event or stage status.
	 * @return bool Whether the operation succeeded.
	 */
	public function update_status( int $event_id, string $status ): bool {
		if ( ! in_array( $status, self::OVERALL_STATUSES, true ) ) {
			return false;
		}
		return $this->update( $event_id, array( 'overall_status' => $status ) );
	}

	/**
	 * Update allowlisted fields on a stored event.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @param array $changes Method argument.
	 * @return bool Whether the operation succeeded.
	 */
	public function update( int $event_id, array $changes ): bool {
		global $wpdb;
		$allowed = array(
			'overall_status'            => '%s',
			'certificate_status'        => '%s',
			'student_email_status'      => '%s',
			'admin_email_status'        => '%s',
			'infinity_status'           => '%s',
			'route_id'                  => '%s',
			'route_revision'            => '%d',
			'route_json'                => '%s',
			'document_number'           => '%d',
			'acg_log_id'                => '%d',
			'certificate_id'            => '%s',
			'infinity_item_id'          => '%s',
			'warning_codes'             => '%s',
			'last_error_code'           => '%s',
			'last_error_message'        => '%s',
			'stage_attempts'            => '%s',
			'next_retry_at'             => '%s',
			'last_manual_retry_user_id' => '%d',
			'last_manual_retry_at'      => '%s',
			'locked_until'              => '%s',
		);
		$data    = array();
		$formats = array();
		foreach ( $changes as $field => $value ) {
			if ( isset( $allowed[ $field ] ) ) {
				$data[ $field ] = $value;
				$formats[]      = $allowed[ $field ];
			}
		}
		if ( empty( $data ) ) {
			return false;
		}
		$data['updated_at'] = current_time( 'mysql', true );
		$formats[]          = '%s';
		return false !== $wpdb->update( Alynt_ClassMarker_Bridge_Database::get_event_table(), $data, array( 'id' => $event_id ), $formats, array( '%d' ) );
	}

	/**
	 * Insert a new event or reconcile an idempotent redelivery.
	 *
	 * @since 0.1.0
	 *
	 * @param string $key Canonical external event key.
	 * @param array $normalized Normalized ClassMarker event.
	 * @param string $payload_hash Hash of the canonical payload snapshot.
	 * @param array $route Validated or captured immutable route.
	 * @return array<string,mixed>|\WP_Error Result data on success, or an error on failure.
	 */
	public function insert_or_get( string $key, array $normalized, string $payload_hash, ?array $route = null ) {
		global $wpdb;
		$table   = Alynt_ClassMarker_Bridge_Database::get_event_table();
		$data    = array(
			'external_event_key' => $key,
			'payload_type'       => (string) ( $normalized['payload_type'] ?? '' ),
			'payload_hash'       => $payload_hash,
			'normalized_json'    => wp_json_encode( $normalized ),
			'warning_codes'      => wp_json_encode( $normalized['warning_codes'] ?? array() ),
			'created_at'         => current_time( 'mysql', true ),
		);
		$formats = array( '%s', '%s', '%s', '%s', '%s', '%s' );
		if ( is_array( $route ) ) {
			$data['route_id']       = (string) ( $route['route_id'] ?? '' );
			$data['route_revision'] = (int) ( $route['revision'] ?? 1 );
			$data['route_json']     = wp_json_encode( $route );
			$formats                = array_merge( $formats, array( '%s', '%d', '%s' ) );
		}
		// A concurrent or repeated delivery is expected to hit the unique event
		// key. Suppress only this insert's database notice, then inspect the
		// existing row and restore the caller's prior error-display setting.
		$previous_suppress = $wpdb->suppress_errors( true );
		$result            = $wpdb->insert( $table, $data, $formats );
		$wpdb->suppress_errors( $previous_suppress );
		if ( false !== $result ) {
			return array(
				'id'        => (int) $wpdb->insert_id,
				'duplicate' => false,
				'changed'   => false,
			);
		}
		return $this->resolve_existing_event( $table, $key, $normalized, $payload_hash );
	}

	/**
	 * Resolve the expected unique-key collision as duplicate or revision.
	 *
	 * @param array<string, mixed> $normalized Normalized snapshot.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function resolve_existing_event( string $table, string $key, array $normalized, string $payload_hash ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, payload_hash, certificate_status, overall_status FROM {$table} WHERE external_event_key = %s LIMIT 1", $key ), ARRAY_A );
		if ( ! is_array( $row ) ) {
			return new \WP_Error( 'acmb_event_store_failed', __( 'Webhook event could not be stored.', 'alynt-classmarker-bridge' ) );
		}
		if ( hash_equals( (string) $row['payload_hash'], $payload_hash ) ) {
			return array(
				'id'             => (int) $row['id'],
				'duplicate'      => true,
				'changed'        => false,
				'overall_status' => (string) ( $row['overall_status'] ?? '' ),
			);
		}
		$after_issuance = 'succeeded' === (string) $row['certificate_status'];
		$revision_query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
			"UPDATE {$table} SET payload_hash = %s, normalized_json = %s, warning_codes = %s, event_revision = event_revision + 1, overall_status = %s, updated_at = %s WHERE id = %d",
			$payload_hash,
			wp_json_encode( $normalized ),
			wp_json_encode( $normalized['warning_codes'] ?? array() ),
			$after_issuance ? 'review_required' : 'received',
			current_time( 'mysql', true ),
			(int) $row['id']
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared immediately above.
		$updated = $wpdb->query( $revision_query );
		if ( false === $updated ) {
			return new \WP_Error( 'acmb_event_update_failed', __( 'Webhook event revision could not be stored.', 'alynt-classmarker-bridge' ) );
		}
		return array(
			'id'             => (int) $row['id'],
			'duplicate'      => true,
			'changed'        => true,
			'after_issuance' => $after_issuance,
		);
	}

	/**
	 * Update one event stage and its safe error metadata.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @param string $stage Event stage name.
	 * @param string $status Event or stage status.
	 * @param array{code?:string,message?:string} $error Stage error to record.
	 * @return mixed Method result.
	 */
	public function set_stage( int $event_id, string $stage, string $status, array $error = array() ): bool {
		$field = $this->stage_field( $stage );
		if ( null === $field || ! in_array( $status, self::STAGE_STATUSES, true ) ) {
			return false;
		}
		$event    = $this->get( $event_id );
		$attempts = is_array( $event ) ? json_decode( (string) $event['stage_attempts'], true ) : array();
		$attempts = is_array( $attempts ) ? $attempts : array();
		if ( 'processing' === $status ) {
			$attempts[ $stage ] = absint( $attempts[ $stage ] ?? 0 ) + 1;
		}
		$error_code    = (string) ( $error['code'] ?? '' );
		$error_message = (string) ( $error['message'] ?? '' );
		return $this->update(
			$event_id,
			array(
				$field               => $status,
				'stage_attempts'     => wp_json_encode( $attempts ),
				'last_error_code'    => '' !== $error_code ? $error_code : null,
				'last_error_message' => $error_message ? sanitize_text_field( $error_message ) : null,
			)
		);
	}

	/**
	 * Claim a short lease so concurrent workers cannot repeat an external effect.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @param int $seconds Lease duration in seconds.
	 * @return bool Whether the operation succeeded.
	 */
	public function acquire_lease( int $event_id, int $seconds = 300 ): bool {
		global $wpdb;
		$table = Alynt_ClassMarker_Bridge_Database::get_event_table();
		$now   = current_time( 'mysql', true );
		$until = gmdate( 'Y-m-d H:i:s', time() + max( 30, min( 900, $seconds ) ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$query = $wpdb->prepare( "UPDATE {$table} SET locked_until = %s, updated_at = %s WHERE id = %d AND (locked_until IS NULL OR locked_until < %s)", $until, $now, $event_id, $now );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared immediately above.
		return 1 === $wpdb->query( $query );
	}

	/**
	 * Release a previously acquired event lease.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @return void No return value.
	 */
	public function release_lease( int $event_id ): void {
		$this->update( $event_id, array( 'locked_until' => null ) );
	}

	/**
	 * Reserve a document number at most once for an event. Gaps are intentional.
	 *
	 * @since 0.1.0
	 *
	 * @param int $event_id Stored bridge event ID.
	 * @param int $last_issued_seed Last document number issued before bridge cutover.
	 * @return int Method result.
	 */
	public function reserve_document_number( int $event_id, int $last_issued_seed ): int {
		global $wpdb;
		$event = $this->get( $event_id );
		if ( ! is_array( $event ) ) {
			return 0;
		}
		if ( ! empty( $event['document_number'] ) ) {
			return (int) $event['document_number'];
		}
		$sequences = Alynt_ClassMarker_Bridge_Database::get_sequence_table();
		$now       = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$result = $wpdb->query( $wpdb->prepare( "INSERT INTO {$sequences} (sequence_name, last_value, updated_at) VALUES (%s, LAST_INSERT_ID(%d), %s) ON DUPLICATE KEY UPDATE last_value = LAST_INSERT_ID(last_value + 1), updated_at = VALUES(updated_at)", 'document_number', $last_issued_seed + 1, $now ) );
		if ( false === $result ) {
			return 0;
		}
		$number = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' );
		if ( $number < 1 ) {
			return 0;
		}
		$table = Alynt_ClassMarker_Bridge_Database::get_event_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is derived from the WordPress table prefix.
		$claimed = $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET document_number = %d, updated_at = %s WHERE id = %d AND document_number IS NULL", $number, $now, $event_id ) );
		if ( 1 === $claimed ) {
			return $number;
		}
		$event = $this->get( $event_id );
		return is_array( $event ) ? (int) $event['document_number'] : 0;
	}

	private function stage_field( string $stage ): ?string {
		$fields = array(
			'certificate'   => 'certificate_status',
			'student_email' => 'student_email_status',
			'admin_email'   => 'admin_email_status',
			'infinity'      => 'infinity_status',
		);
		return $fields[ $stage ] ?? null;
	}
}
