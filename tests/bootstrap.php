<?php
declare( strict_types=1 );

define( 'ABSPATH', __DIR__ . DIRECTORY_SEPARATOR );
require_once dirname( __DIR__ ) . '/vendor/autoload.php';

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $code;
		private $message;
		private $data;
		public function __construct( string $code = '', string $message = '', $data = null ) { $this->code = $code; $this->message = $message; $this->data = $data; }
		public function get_error_code(): string { return $this->code; }
		public function get_error_message(): string { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}
if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		private $body;
		private $headers;
		public function __construct( string $body = '', array $headers = array() ) { $this->body = $body; $this->headers = $headers; }
		public function get_body(): string { return $this->body; }
		public function get_header( string $name ): string { return (string) ( $this->headers[ strtolower( $name ) ] ?? '' ); }
	}
}
if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		private $data;
		private $status;
		public function __construct( array $data, int $status ) { $this->data = $data; $this->status = $status; }
		public function get_data(): array { return $this->data; }
		public function get_status(): int { return $this->status; }
	}
}
final class Alynt_ClassMarker_Bridge_Test_Wpdb {
	public $prefix = 'wp_';
	public $insert_id = 91;
	public $insert_data = array();
	public $insert_result = 1;
	public $row = null;
	public $queries = array();
	public $query_result = 1;
	public $last_insert_id = 0;
	public $update_data = array();
	public $update_history = array();
	public $update_where = array();
	public $suppress_errors_calls = array();
	public $results = array();
	public $vars = array();
	public $last_prepared_query = '';
	public $last_row_query = '';
	private $suppress_errors = false;

	public function suppress_errors( bool $suppress = true ): bool {
		$previous = $this->suppress_errors;
		$this->suppress_errors = $suppress;
		$this->suppress_errors_calls[] = $suppress;
		return $previous;
	}

	public function insert( string $table, array $data, array $formats ) {
		$this->insert_data = $data;
		return $this->insert_result;
	}

	public function prepare( string $query, ...$arguments ): string {
		foreach ( $arguments as $argument ) {
			$query = preg_replace( '/%[sdf]/', is_int( $argument ) ? (string) $argument : "'" . (string) $argument . "'", $query, 1 );
		}
		$this->last_prepared_query = $query;
		return $query;
	}

	public function get_row( string $query, string $output ) {
		$this->last_row_query = $query;
		return $this->row;
	}

	public function query( string $query ) {
		$this->queries[] = $query;
		return $this->query_result;
	}

	public function get_var( string $query ) {
		if ( ! empty( $this->vars ) ) {
			return array_shift( $this->vars );
		}
		return $this->last_insert_id;
	}

	public function get_results( string $query, string $output ): array {
		return $this->results;
	}

	public function esc_like( string $value ): string {
		return addcslashes( $value, '_%\\' );
	}

	public function update( string $table, array $data, array $where, array $formats, array $where_formats ): int {
		$this->update_data = $data;
		$this->update_history[] = $data;
		$this->update_where = $where;
		return 1;
	}
}
function __( string $text, string $domain = '' ): string { return $text; }
function is_wp_error( $value ): bool { return $value instanceof WP_Error; }
function absint( $value ): int { return abs( (int) $value ); }
function sanitize_key( string $value ): string { return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', $value ) ); }
function sanitize_text_field( string $value ): string { return trim( strip_tags( $value ) ); }
function sanitize_email( string $value ): string { $email = filter_var( trim( $value ), FILTER_VALIDATE_EMAIL ); return false === $email ? '' : $email; }
function wp_generate_uuid4(): string { return '11111111-1111-4111-8111-111111111111'; }
function wp_timezone(): DateTimeZone { return new DateTimeZone( 'UTC' ); }
function wp_date( string $format, int $timestamp, ?DateTimeZone $timezone = null ): string { return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone ?: wp_timezone() )->format( $format ); }
function post_type_exists( string $type ): bool { return true; }
function get_post( int $id ) { return $id > 0 ? (object) array( 'ID' => $id, 'post_type' => 1 === $id ? 'acg_cert_template' : 'acg_email_template' ) : null; }
function get_post_meta( int $id, string $key, bool $single = true ) { if ( 'acg_email_enabled' === $key ) { return true; } if ( 'acg_email_template_id' === $key ) { return 1; } if ( 'acg_template_variables' === $key ) { return wp_json_encode( array( array( 'key' => 'student_name', 'required' => true ) ) ); } return ''; }
function wp_json_encode( $value ): string { return json_encode( $value ); }
function get_option( string $option, $default = false ) { return $default; }
function get_bloginfo( string $show = '' ): string { return '6.9.1'; }
function wp_parse_args( $args, $defaults = array() ): array { return array_merge( $defaults, is_array( $args ) ? $args : array() ); }
function add_settings_error( string $setting, string $code, string $message ): void {}
function current_time( string $type, bool $gmt = false ): string { return '2026-07-21 12:00:00'; }
function wp_remote_request( string $url, array $arguments ) {
	$GLOBALS['acmb_test_http_requests'][] = array( 'url' => $url, 'arguments' => $arguments );
	if ( ! empty( $GLOBALS['acmb_test_http_throw'] ) ) {
		throw new RuntimeException( 'Simulated transport exception.' );
	}
	return array_shift( $GLOBALS['acmb_test_http_responses'] );
}
function wp_remote_retrieve_response_code( array $response ): int { return (int) $response['code']; }
function wp_remote_retrieve_body( array $response ): string { return (string) $response['body']; }
function wp_rand( int $min = 0, int $max = 0 ): int { return $min; }
function as_schedule_single_action( int $timestamp, string $hook, array $arguments, string $group ): int {
	$GLOBALS['acmb_test_scheduled_actions'][] = array( 'timestamp' => $timestamp, 'hook' => $hook, 'arguments' => $arguments, 'group' => $group );
	return 1;
}
function as_next_scheduled_action( string $hook, array $arguments, string $group ) {
	return $GLOBALS['acmb_test_next_scheduled_action'];
}
function as_schedule_recurring_action( int $timestamp, int $interval, string $hook, array $arguments, string $group ): int {
	$GLOBALS['acmb_test_recurring_actions'][] = array( 'timestamp' => $timestamp, 'interval' => $interval, 'hook' => $hook, 'arguments' => $arguments, 'group' => $group );
	return 1;
}
function add_action( string $hook, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	$GLOBALS['acmb_test_registered_actions'][] = array( 'hook' => $hook, 'callback' => $callback, 'priority' => $priority, 'accepted_args' => $accepted_args );
	return true;
}
function did_action( string $hook ): int {
	if ( 'plugins_loaded' === $hook ) {
		return (int) $GLOBALS['acmb_test_plugins_loaded'];
	}
	return (int) ( $GLOBALS['acmb_test_actions_fired'][ $hook ] ?? 0 );
}
function is_admin(): bool { return false; }
function wp_get_environment_type(): string { return 'staging'; }

define( 'ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET', 'unit-test-secret' );
define( 'ALYNT_CLASSMARKER_BRIDGE_VERSION', '0.1.0' );
define( 'ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION', 'alynt_classmarker_bridge_settings' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );

$GLOBALS['acmb_test_http_requests']  = array();
$GLOBALS['acmb_test_http_responses'] = array();
$GLOBALS['acmb_test_http_throw'] = false;
$GLOBALS['acmb_test_scheduled_actions'] = array();
$GLOBALS['acmb_test_next_scheduled_action'] = false;
$GLOBALS['acmb_test_recurring_actions'] = array();
$GLOBALS['acmb_test_registered_actions'] = array();
$GLOBALS['acmb_test_plugins_loaded'] = 0;
$GLOBALS['acmb_test_actions_fired']  = array();

require_once dirname( __DIR__ ) . '/includes/class-settings-schema.php';
require_once dirname( __DIR__ ) . '/includes/class-route-validator.php';
require_once dirname( __DIR__ ) . '/includes/class-route-resolver.php';
require_once dirname( __DIR__ ) . '/includes/class-eligibility-evaluator.php';
require_once dirname( __DIR__ ) . '/includes/class-payload-normalizer.php';
require_once dirname( __DIR__ ) . '/includes/class-variable-resolver.php';
require_once dirname( __DIR__ ) . '/includes/class-database.php';
require_once dirname( __DIR__ ) . '/includes/class-activator.php';
require_once dirname( __DIR__ ) . '/includes/class-event-repository.php';
require_once dirname( __DIR__ ) . '/includes/class-event-query-repository.php';
require_once dirname( __DIR__ ) . '/includes/class-event-health-repository.php';
require_once dirname( __DIR__ ) . '/includes/class-event-processor.php';
require_once dirname( __DIR__ ) . '/includes/class-event-error-recorder.php';
require_once dirname( __DIR__ ) . '/includes/class-event-completion.php';
require_once dirname( __DIR__ ) . '/includes/class-notification-state-recorder.php';
require_once dirname( __DIR__ ) . '/includes/class-infinity-processor.php';
require_once dirname( __DIR__ ) . '/includes/class-retention-service.php';
require_once dirname( __DIR__ ) . '/includes/class-health-report.php';
require_once dirname( __DIR__ ) . '/includes/class-admin-events.php';
require_once dirname( __DIR__ ) . '/includes/class-acg-client.php';
require_once dirname( __DIR__ ) . '/includes/class-rest-api.php';
require_once dirname( __DIR__ ) . '/includes/class-settings.php';
require_once dirname( __DIR__ ) . '/includes/class-infinity-client.php';
require_once dirname( __DIR__ ) . '/includes/class-plugin.php';
require_once dirname( __DIR__ ) . '/includes/class-fixture-runner.php';
