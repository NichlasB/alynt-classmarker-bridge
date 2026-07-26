<?php
/**
 * Trusted Alynt Certificate Generator adapter.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Trusted Alynt Certificate Generator adapter.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Acg_Client {
	/**
	 * Request certificate generation and notifications from ACG.
	 *
	 * @since 0.1.0
	 *
	 * @param array $event Stored or normalized event data.
	 * @param array $route Validated or captured immutable route.
	 * @param array $variables Resolved ACG certificate variables.
	 * @param array $email_context ACG email-only placeholder values.
	 * @return array<string,mixed>|\WP_Error Result data on success, or an error on failure.
	 */
	public function generate( array $event, array $route, array $variables, array $email_context ) {
		if ( ! function_exists( '\\Alynt\\CertificateGenerator\\alynt_certificate_generator_generate' ) ) {
			return new \WP_Error( 'acmb_acg_missing', __( 'Alynt Certificate Generator is unavailable.', 'alynt-classmarker-bridge' ), array( 'retryable' => false ) );
		}
		// ACG keeps certificate variables and email-only context deliberately
		// disjoint. Certificate variables are already made available to its
		// email renderer from the certificate log, so retain them there and
		// pass only genuinely email-only values in the context map.
		$email_context = array_diff_key( $email_context, $variables );
		try {
			$result = \Alynt\CertificateGenerator\alynt_certificate_generator_generate(
				array(
					'contract_version'          => '1',
					'template_id'               => (int) $route['template_id'],
					'variables'                 => $variables,
					'email_context'             => $email_context,
					'notification_template_ids' => array( (int) $route['student_email_template_id'], (int) $route['admin_email_template_id'] ),
					'notification_policy'       => 'send',
					'context'                   => array(
						'source'             => 'classmarker',
						'external_event_key' => (string) $event['external_event_key'],
						'method'             => 'classmarker_bridge',
						'occurred_at'        => gmdate( 'c', (int) $event['time_finished'] ),
					),
				),
			);
		} catch ( \Throwable $error ) {
			return $this->unexpected_failure();
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( ! is_array( $result ) || empty( $result['log_id'] ) || empty( $result['certificate_id'] ) || ! isset( $result['notifications'] ) || ! is_array( $result['notifications'] ) ) {
			return $this->invalid_response();
		}
		return $result;
	}

	/**
	 * Retry one failed ACG notification without regenerating the certificate.
	 *
	 * @since 0.1.0
	 *
	 * @param array $event Stored or normalized event data.
	 * @param int $template_id ACG email template ID.
	 * @return array<string,mixed>|\WP_Error Result data on success, or an error on failure.
	 */
	public function retry_notification( array $event, int $template_id ) {
		if ( ! function_exists( '\\Alynt\\CertificateGenerator\\alynt_certificate_generator_retry_notifications' ) ) {
			return new \WP_Error( 'acmb_acg_missing', __( 'Alynt Certificate Generator is unavailable.', 'alynt-classmarker-bridge' ), array( 'retryable' => false ) );
		}
		try {
			$result = \Alynt\CertificateGenerator\alynt_certificate_generator_retry_notifications(
				array(
					'contract_version'          => '1',
					'log_id'                    => (int) $event['acg_log_id'],
					'notification_template_ids' => array( $template_id ),
					'context'                   => array(
						'source'             => 'classmarker',
						'external_event_key' => (string) $event['external_event_key'],
						'method'             => 'classmarker_bridge',
						'occurred_at'        => gmdate( 'c', (int) $event['time_finished'] ),
					),
				),
			);
		} catch ( \Throwable $error ) {
			return $this->unexpected_failure();
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return is_array( $result ) && isset( $result['notifications'] ) && is_array( $result['notifications'] ) ? $result : $this->invalid_response();
	}

	private function invalid_response(): \WP_Error {
		return new \WP_Error( 'acmb_acg_response_invalid', __( 'Alynt Certificate Generator returned an invalid response.', 'alynt-classmarker-bridge' ), array( 'retryable' => false ) );
	}

	private function unexpected_failure(): \WP_Error {
		return new \WP_Error( 'acmb_acg_unexpected_failure', __( 'Alynt Certificate Generator could not complete the request.', 'alynt-classmarker-bridge' ), array( 'retryable' => true ) );
	}
}
