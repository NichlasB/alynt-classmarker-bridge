<?php
/**
 * Non-production WP-CLI fixture runner for controlled route validation.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Non-production WP-CLI fixture runner for controlled route validation.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Fixture_Runner {
	private const COMMAND_CONFIRMATION = 'run-fixture';

	/**
	 * Register only when a server operator has explicitly enabled fixtures.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function register(): void {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! defined( 'ALYNT_CLASSMARKER_BRIDGE_ENABLE_FIXTURE_RUNNER' ) || true !== ALYNT_CLASSMARKER_BRIDGE_ENABLE_FIXTURE_RUNNER ) {
			return;
		}

		\WP_CLI::add_command( 'acmb fixture run', array( $this, 'run' ) );
	}

	/**
	 * Send a deliberately synthetic, signed ClassMarker-format result through the local REST endpoint.
	 *
	 * @since 0.1.0
	 *
	 * @param string[] $arguments Method argument.
	 * @param array $associative_args Command options.
	 * @return void No return value.
	 */
	public function run( array $arguments, array $associative_args ): void {
		unset( $arguments );
		$this->assert_safe_runtime();
		$this->assert_confirmation( $associative_args );
		$payload = $this->payload( $associative_args );
		$this->assert_enabled_route( $payload );
		$raw = wp_json_encode( $payload );
		if ( ! is_string( $raw ) ) {
			\WP_CLI::error( __( 'Fixture payload could not be encoded.', 'alynt-classmarker-bridge' ) );
		}

		$request = new \WP_REST_Request( 'POST', '/alynt-classmarker-bridge/v1/results' );
		$request->set_body( $raw );
		$request->set_header( 'content-type', 'application/json' );
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required to reproduce ClassMarker's HMAC header format.
		$request->set_header( 'x-classmarker-hmac-sha256', base64_encode( hash_hmac( 'sha256', $raw, (string) ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET, true ) ) );
		$response = rest_do_request( $request );
		if ( is_wp_error( $response ) ) {
			\WP_CLI::error( $response->get_error_code() . ': ' . $response->get_error_message() );
		}
		if ( $response->get_status() >= 400 ) {
			$data = $response->get_data();
			\WP_CLI::error( is_array( $data ) && isset( $data['code'] ) ? (string) $data['code'] : __( 'Fixture request was rejected.', 'alynt-classmarker-bridge' ) );
		}

		$data = $response->get_data();
		\WP_CLI::success(
			sprintf(
				/* translators: %d: Bridge event ID. */
				__( 'Synthetic fixture accepted as bridge event %d.', 'alynt-classmarker-bridge' ),
				is_array( $data ) ? (int) ( $data['event_id'] ?? 0 ) : 0
			)
		);
	}

	/**
	 * Build the minimum supported ClassMarker link-result payload.
	 *
	 * @since 0.1.0
	 *
	 * @param array $arguments Method argument.
	 * @return array<string,mixed> Method result.
	 */
	public function payload( array $arguments ): array {
		$test_id        = $this->positive_integer( $arguments, 'test-id' );
		$link_id        = $this->positive_integer( $arguments, 'link-id' );
		$link_result_id = $this->positive_integer( $arguments, 'link-result-id' );
		$percentage     = $this->percentage( $arguments );
		$email          = $this->fixture_email( $arguments );
		$now            = time();
		$result         = array(
			'link_result_id'   => $link_result_id,
			'user_id'          => 'acmb-fixture-' . $link_result_id,
			'email'            => $email,
			'first'            => 'ACG',
			'last'             => 'Fixture',
			'percentage'       => $percentage,
			'requires_grading' => 'no',
			'time_started'     => $now - 60,
			'time_finished'    => $now,
		);
		if ( ! empty( $arguments['certificate-name'] ) ) {
			$result['extra_info2_answer'] = sanitize_text_field( (string) $arguments['certificate-name'] );
		}

		return array(
			'payload_status' => 'live',
			'payload_type'   => 'single_user_test_results_link',
			'test'           => array( 'test_id' => $test_id ),
			'link'           => array( 'link_id' => $link_id ),
			'result'         => $result,
		);
	}

	/** @param array<string, string> $arguments */
	private function assert_confirmation( array $arguments ): void {
		if ( self::COMMAND_CONFIRMATION !== (string) ( $arguments['confirm'] ?? '' ) ) {
			\WP_CLI::error( __( 'Pass --confirm=run-fixture to acknowledge this synthetic staging operation.', 'alynt-classmarker-bridge' ) );
		}
	}

	private function assert_safe_runtime(): void {
		if ( 'production' === wp_get_environment_type() ) {
			\WP_CLI::error( __( 'Fixture runner is never available in a production environment.', 'alynt-classmarker-bridge' ) );
		}
		if ( ! defined( 'ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET' ) || '' === (string) ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET ) {
			\WP_CLI::error( __( 'ClassMarker signing secret is not configured.', 'alynt-classmarker-bridge' ) );
		}
	}

	/**
	 * Refuse a fixture that would be retained only as an unmapped/rejected event.
	 *
	 * @param array<string, mixed> $payload Synthetic ClassMarker payload.
	 */
	private function assert_enabled_route( array $payload ): void {
		$normalized = ( new Alynt_ClassMarker_Bridge_Payload_Normalizer() )->normalize( $payload );
		if ( is_wp_error( $normalized ) ) {
			\WP_CLI::error( __( 'Fixture payload does not satisfy the bridge normalizer.', 'alynt-classmarker-bridge' ) );
		}
		$settings = wp_parse_args( get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ), ( new Alynt_ClassMarker_Bridge_Settings_Schema() )->get_defaults() );
		$route    = ( new Alynt_ClassMarker_Bridge_Route_Resolver() )->resolve( is_array( $settings['routes'] ?? null ) ? $settings['routes'] : array(), $normalized );
		if ( null === $route ) {
			\WP_CLI::error( __( 'No enabled bridge route matches this fixture test and link ID.', 'alynt-classmarker-bridge' ) );
		}
	}

	/** @param array<string, string> $arguments */
	private function fixture_email( array $arguments ): string {
		$email = sanitize_email( (string) ( $arguments['email'] ?? '' ) );
		if ( ! preg_match( '/^acmb-fixture-[a-z0-9-]+@example\\.test$/', $email ) ) {
			\WP_CLI::error( __( 'Fixture email must use the acmb-fixture-*@example.test pattern.', 'alynt-classmarker-bridge' ) );
		}
		return $email;
	}

	/** @param array<string, string> $arguments */
	private function percentage( array $arguments ): float {
		$value = $arguments['percentage'] ?? null;
		if ( ! is_numeric( $value ) || (float) $value < 0 || (float) $value > 100 ) {
			\WP_CLI::error( __( 'Fixture percentage must be a number from 0 to 100.', 'alynt-classmarker-bridge' ) );
		}
		return (float) $value;
	}

	/** @param array<string, string> $arguments */
	private function positive_integer( array $arguments, string $key ): int {
		$value = absint( $arguments[ $key ] ?? 0 );
		if ( $value < 1 ) {
			/* translators: %s: Required fixture command option name. */
			\WP_CLI::error( sprintf( __( 'Fixture --%s must be a positive integer.', 'alynt-classmarker-bridge' ), $key ) );
		}
		return $value;
	}
}
