<?php
/**
 * ClassMarker webhook intake endpoint.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * ClassMarker webhook intake endpoint.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Rest_Api {
	private const MAX_BODY_BYTES = 65536;

	/**
	 * Register the service with WordPress.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function register(): void {
		register_rest_route(
			'alynt-classmarker-bridge/v1',
			'/results',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'receive' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Authenticate, normalize, persist, and queue a ClassMarker webhook.
	 *
	 * @since 0.1.0
	 *
	 * @param \WP_REST_Request $request Method argument.
	 * @return mixed Method result.
	 */
	public function receive( \WP_REST_Request $request ) {
		$raw = $request->get_body();
		if ( strlen( $raw ) > self::MAX_BODY_BYTES ) {
			return $this->error( 'acmb_payload_too_large', __( 'Webhook payload exceeds the permitted size.', 'alynt-classmarker-bridge' ), 413 );
		}
		if ( ! $this->is_json_content_type( (string) $request->get_header( 'content-type' ) ) ) {
			return $this->error( 'acmb_content_type_invalid', __( 'Webhook payload must be JSON.', 'alynt-classmarker-bridge' ), 415 );
		}
		if ( ! $this->valid_signature( $raw, (string) $request->get_header( 'x-classmarker-hmac-sha256' ) ) ) {
			return $this->error( 'acmb_signature_invalid', __( 'Invalid webhook signature.', 'alynt-classmarker-bridge' ), 401 );
		}
		$payload = json_decode( $raw, true );
		if ( ! is_array( $payload ) ) {
			return $this->error( 'acmb_payload_invalid', __( 'Invalid webhook payload.', 'alynt-classmarker-bridge' ), 400 );
		}
		if ( 'verify' === sanitize_key( (string) ( $payload['payload_status'] ?? '' ) ) ) {
			return new \WP_REST_Response( array( 'status' => 'verified' ), 200 );
		}
		if ( 'live' !== sanitize_key( (string) ( $payload['payload_status'] ?? '' ) ) ) {
			return $this->error( 'acmb_payload_status_invalid', __( 'The ClassMarker payload status is unsupported.', 'alynt-classmarker-bridge' ), 400 );
		}

		$normalizer = new Alynt_ClassMarker_Bridge_Payload_Normalizer();
		$normalized = $normalizer->normalize( $payload );
		if ( is_wp_error( $normalized ) ) {
			return $this->error( $normalized->get_error_code(), $normalized->get_error_message(), 400 );
		}
		$settings = wp_parse_args( get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ), ( new Alynt_ClassMarker_Bridge_Settings_Schema() )->get_defaults() );
		$route    = ( new Alynt_ClassMarker_Bridge_Route_Resolver() )->resolve( is_array( $settings['routes'] ?? null ) ? $settings['routes'] : array(), $normalized );
		$event    = ( new Alynt_ClassMarker_Bridge_Event_Repository() )->insert_or_get( $normalizer->event_key( $normalized ), $normalized, hash( 'sha256', $raw ), $route );
		if ( is_wp_error( $event ) ) {
			return $this->error( 'acmb_event_store_failed', __( 'Webhook event could not be accepted.', 'alynt-classmarker-bridge' ), 503 );
		}
		if ( $this->should_enqueue( $event ) ) {
			if ( ! ( new Alynt_ClassMarker_Bridge_Event_Processor() )->enqueue( (int) $event['id'] ) ) {
				return $this->error( 'acmb_queue_unavailable', __( 'Webhook processing could not be queued.', 'alynt-classmarker-bridge' ), 503 );
			}
			if ( empty( $event['after_issuance'] ) ) {
				( new Alynt_ClassMarker_Bridge_Event_Repository() )->update_status( (int) $event['id'], 'queued' );
			}
		}
		return new \WP_REST_Response(
			array(
				'status'    => 'accepted',
				'event_id'  => (int) $event['id'],
				'duplicate' => (bool) $event['duplicate'],
			),
			202
		);
	}

	/** @param array<string, mixed> $event Stored or resolved event metadata. */
	private function should_enqueue( array $event ): bool {
		return empty( $event['duplicate'] ) || ! empty( $event['changed'] ) || 'received' === (string) ( $event['overall_status'] ?? '' );
	}

	private function valid_signature( string $raw, string $signature ): bool {
		$secret = defined( 'ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET' ) ? (string) ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET : '';
		return self::verify_hmac( $raw, $signature, $secret );
	}

	/**
	 * Verify the ClassMarker HMAC from its exact raw payload and shared secret.
	 *
	 * @since 0.1.0
	 *
	 * @param string $raw Exact raw request body.
	 * @param string $signature Submitted hexadecimal HMAC signature.
	 * @param string $secret Configured ClassMarker webhook secret.
	 * @return bool Whether the operation succeeded.
	 */
	public static function verify_hmac( string $raw, string $signature, string $secret ): bool {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Required to validate ClassMarker's Base64 HMAC header.
		if ( '' === $secret || '' === $signature || false === base64_decode( $signature, true ) ) {
			return false;
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required to reproduce ClassMarker's Base64 HMAC format.
		$expected = base64_encode( hash_hmac( 'sha256', $raw, $secret, true ) );
		return hash_equals( $expected, $signature );
	}

	private function is_json_content_type( string $content_type ): bool {
		return 1 === preg_match( '/^application\/json(?:\s*;|$)/i', trim( $content_type ) );
	}

	private function error( string $code, string $message, int $status ): \WP_Error {
		return new \WP_Error( $code, $message, array( 'status' => $status ) );
	}
}
