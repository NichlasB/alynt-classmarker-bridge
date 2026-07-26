<?php
/**
 * Bridge database lifecycle.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Bridge database lifecycle.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Database {
	private const SCHEMA_VERSION = '0.3.1';

	/**
	 * Run the database migration when the stored schema is outdated.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public static function maybe_migrate(): void {
		if ( self::SCHEMA_VERSION !== (string) get_option( 'alynt_classmarker_bridge_db_version', '' ) ) {
			self::migrate();
		}
	}

	/**
	 * Create or update the bridge database tables.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public static function migrate(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$events    = self::get_event_table();
		$sequences = self::get_sequence_table();
		$charset   = $wpdb->get_charset_collate();
		$sql       = "CREATE TABLE {$events} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			external_event_key varchar(191) NOT NULL,
			payload_type varchar(64) NOT NULL,
			payload_hash char(64) NOT NULL,
			event_revision bigint(20) unsigned NOT NULL DEFAULT 1,
			overall_status varchar(32) NOT NULL DEFAULT 'received',
			certificate_status varchar(32) NOT NULL DEFAULT 'not_applicable',
			student_email_status varchar(32) NOT NULL DEFAULT 'not_applicable',
			admin_email_status varchar(32) NOT NULL DEFAULT 'not_applicable',
			infinity_status varchar(32) NOT NULL DEFAULT 'not_applicable',
			normalized_json longtext NOT NULL,
			route_id varchar(64) NULL,
			route_revision bigint(20) unsigned NULL,
			route_json longtext NULL,
			document_number bigint(20) unsigned NULL,
			acg_log_id bigint(20) unsigned NULL,
			certificate_id varchar(191) NULL,
			infinity_item_id varchar(191) NULL,
			warning_codes longtext NULL,
			last_error_code varchar(191) NULL,
			last_error_message text NULL,
			stage_attempts longtext NULL,
			next_retry_at datetime NULL,
			last_manual_retry_user_id bigint(20) unsigned NULL,
			last_manual_retry_at datetime NULL,
			locked_until datetime NULL,
			created_at datetime NOT NULL,
			updated_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY external_event_key (external_event_key),
			KEY overall_status (overall_status),
			KEY next_retry_at (next_retry_at),
			KEY route_id (route_id)
		) {$charset};";
		dbDelta( $sql );
		dbDelta(
			"CREATE TABLE {$sequences} (
			sequence_name varchar(64) NOT NULL,
			last_value bigint(20) unsigned NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (sequence_name)
			) {$charset};"
		);
		if ( self::table_exists( $events ) && self::table_exists( $sequences ) ) {
			update_option( 'alynt_classmarker_bridge_db_version', self::SCHEMA_VERSION );
		}
	}

	/** Confirm a dbDelta target exists before marking the schema current. */
	private static function table_exists( string $table ): bool {
		global $wpdb;
		$query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query is prepared immediately above.
		return $table === (string) $wpdb->get_var( $query );
	}

	/**
	 * Return the fully prefixed event table name.
	 *
	 * @since 0.1.0
	 * @return string Resolved string value.
	 */
	public static function get_event_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'acmb_events';
	}

	/**
	 * Return the fully prefixed document-number sequence table name.
	 *
	 * @since 0.1.0
	 * @return string Resolved string value.
	 */
	public static function get_sequence_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'acmb_sequences';
	}
}
