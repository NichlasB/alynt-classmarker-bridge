<?php
/**
 * Declarative bridge route-variable resolver.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Declarative bridge route-variable resolver.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Variable_Resolver {
	/**
	 * Resolve validated bridge data.
	 *
	 * @since 0.1.0
	 *
	 * @param array $event Stored or normalized event data.
	 * @param array $route Validated or captured immutable route.
	 * @param int $document_number Reserved bridge document number.
	 * @return array<string,string>|\WP_Error Result data on success, or an error on failure.
	 */
	public function resolve( array $event, array $route, int $document_number ) {
		$map = isset( $route['variable_map'] ) && is_array( $route['variable_map'] ) ? $route['variable_map'] : array();
		if ( empty( $map ) || $document_number < 1 ) {
			return new \WP_Error( 'acmb_variable_resolution_failed', __( 'The selected route cannot resolve its certificate variables.', 'alynt-classmarker-bridge' ) );
		}
		$values = array();
		foreach ( $map as $key => $source ) {
			$value = $this->source_value( (string) $source, $event, $route, $document_number );
			if ( null === $value ) {
				return new \WP_Error( 'acmb_variable_resolution_failed', __( 'A route variable source could not be resolved.', 'alynt-classmarker-bridge' ) );
			}
			$values[ (string) $key ] = $value;
		}
		return $values;
	}

	/**
	 * Build the email-only variables for ACG notifications.
	 *
	 * @since 0.1.0
	 *
	 * @param array $event Stored or normalized event data.
	 * @param array $route Validated or captured immutable route.
	 * @param string $admin_recipient Administrator recipient email address.
	 * @return array<string,string> Method result.
	 */
	public function email_context( array $event, array $route, string $admin_recipient ): array {
		return array(
			'student_email'     => (string) $event['email'],
			'admin_recipient'   => $admin_recipient,
			'certificate_name'  => (string) $event['certificate_name'],
			'course_title'      => (string) $route['course_title'],
			'certificate_title' => (string) $route['certificate_title'],
			'completed_long'    => $this->completed_date( (int) $event['time_finished'], 'F j, Y' ),
			'completed_mmddyy'  => $this->completed_date( (int) $event['time_finished'], 'm/d/y' ),
		);
	}

	/** @param array<string, mixed> $event @param array<string, mixed> $route */
	private function source_value( string $source, array $event, array $route, int $document_number ): ?string {
		if ( 0 === strpos( $source, 'constant:' ) ) {
			return trim( substr( $source, 9 ) );
		}
		if ( 0 === strpos( $source, 'event.' ) ) {
			$key = substr( $source, 6 );
			return isset( $event[ $key ] ) && is_scalar( $event[ $key ] ) ? (string) $event[ $key ] : null;
		}
		if ( 'route.course_title' === $source || 'route.certificate_title' === $source ) {
			$key = substr( $source, 6 );
			return isset( $route[ $key ] ) ? (string) $route[ $key ] : null;
		}
		if ( 'sequence.document_number' === $source ) {
			return (string) $document_number;
		}
		if ( 'date.completed_long' === $source ) {
			return $this->completed_date( (int) $event['time_finished'], 'F j, Y' );
		}
		if ( 'date.completed_mmddyy' === $source ) {
			return $this->completed_date( (int) $event['time_finished'], 'm/d/y' );
		}
		return null;
	}

	private function completed_date( int $timestamp, string $format ): string {
		return $timestamp > 0 ? wp_date( $format, $timestamp, wp_timezone() ) : '';
	}
}
