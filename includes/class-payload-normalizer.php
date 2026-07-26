<?php
/**
 * ClassMarker payload validation and privacy-minimized normalization.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * ClassMarker payload validation and privacy-minimized normalization.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Payload_Normalizer {
	/** @var string[] */
	private const TYPES = array( 'single_user_test_results_link', 'single_user_test_results_group' );

	/**
	 * Validate and normalize a ClassMarker result payload.
	 *
	 * @since 0.1.0
	 *
	 * @param array $payload Decoded ClassMarker payload.
	 * @return array<string,mixed>|\WP_Error Result data on success, or an error on failure.
	 */
	public function normalize( array $payload ) {
		$type = sanitize_key( (string) ( $payload['payload_type'] ?? '' ) );
		if ( ! in_array( $type, self::TYPES, true ) ) {
			return new \WP_Error( 'acmb_payload_type_invalid', __( 'The ClassMarker payload type is unsupported.', 'alynt-classmarker-bridge' ) );
		}
		$result  = isset( $payload['result'] ) && is_array( $payload['result'] ) ? $payload['result'] : array();
		$test    = isset( $payload['test'] ) && is_array( $payload['test'] ) ? $payload['test'] : array();
		$link    = isset( $payload['link'] ) && is_array( $payload['link'] ) ? $payload['link'] : array();
		$group   = isset( $payload['group'] ) && is_array( $payload['group'] ) ? $payload['group'] : array();
		$is_link = 'single_user_test_results_link' === $type;

		$test_id       = absint( $test['test_id'] ?? 0 );
		$assignment_id = absint( $is_link ? ( $link['link_id'] ?? 0 ) : ( $group['group_id'] ?? 0 ) );
		$link_result   = absint( $result['link_result_id'] ?? 0 );
		$user_id       = sanitize_text_field( (string) ( $result['user_id'] ?? '' ) );
		$email         = sanitize_email( (string) ( $result['email'] ?? '' ) );
		$percentage    = $this->percentage( $result['percentage'] ?? null );
		$grading       = sanitize_key( (string) ( $result['requires_grading'] ?? '' ) );
		$started       = absint( $result['time_started'] ?? 0 );
		$finished      = absint( $result['time_finished'] ?? 0 );

		if ( $test_id < 1 || $assignment_id < 1 || '' === $email || is_wp_error( $percentage ) || ! in_array( $grading, array( 'yes', 'no' ), true ) || $started < 1 || $finished < $started || ( $is_link && $link_result < 1 ) || ( ! $is_link && ( '' === $user_id || strlen( $user_id ) > 100 ) ) ) {
			return new \WP_Error( 'acmb_payload_invalid', __( 'The ClassMarker payload is missing a required or valid result field.', 'alynt-classmarker-bridge' ) );
		}

		$first            = $this->clean_name( $result['first'] ?? '' );
		$last             = $this->clean_name( $result['last'] ?? '' );
		$certificate_name = $this->clean_name( $result['extra_info2_answer'] ?? '' );
		$fallback_name    = trim( $first . ' ' . $last );
		$warnings         = array();
		if ( '' === $certificate_name ) {
			$certificate_name = $fallback_name;
			$warnings[]       = 'certificate_name_fallback';
		}
		if ( '' === $certificate_name ) {
			return new \WP_Error( 'acmb_certificate_name_missing', __( 'The ClassMarker result does not contain a usable certificate name.', 'alynt-classmarker-bridge' ) );
		}

		return array(
			'payload_type'        => $type,
			'test_id'             => $test_id,
			'assignment_type'     => $is_link ? 'link' : 'group',
			'assignment_id'       => $assignment_id,
			'link_result_id'      => $link_result > 0 ? $link_result : null,
			'classmarker_user_id' => '' !== $user_id ? $user_id : null,
			'first_name'          => $first,
			'last_name'           => $last,
			'email'               => $email,
			'percentage'          => $percentage,
			'requires_grading'    => $grading,
			'time_started'        => $started,
			'time_finished'       => $finished,
			'certificate_name'    => $certificate_name,
			'warning_codes'       => $warnings,
		);
	}

	/**
	 * Build the canonical idempotency key for a normalized event.
	 *
	 * @since 0.1.0
	 *
	 * @param array $normalized Normalized ClassMarker event.
	 * @return string Resolved string value.
	 */
	public function event_key( array $normalized ): string {
		if ( 'link' === $normalized['assignment_type'] ) {
			return 'classmarker:link:' . (int) $normalized['link_result_id'];
		}
		return sprintf( 'classmarker:group:%d:%d:%s:%d', (int) $normalized['test_id'], (int) $normalized['assignment_id'], (string) $normalized['classmarker_user_id'], (int) $normalized['time_started'] );
	}

	/** @param mixed $value @return float|\WP_Error */
	private function percentage( $value ) {
		if ( ! is_numeric( $value ) ) {
			return new \WP_Error( 'acmb_percentage_invalid' );
		}
		$value = (float) $value;
		return $value >= 0 && $value <= 100 ? $value : new \WP_Error( 'acmb_percentage_invalid' );
	}

	/** @param mixed $value */
	private function clean_name( $value ): string {
		$value = preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', (string) $value );
		return trim( sanitize_text_field( (string) $value ) );
	}
}
