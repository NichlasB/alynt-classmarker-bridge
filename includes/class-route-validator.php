<?php
/**
 * Immutable ClassMarker route validation.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable ClassMarker route validation.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Route_Validator {
	/**
	 * Validate and normalize a bridge route.
	 *
	 * @since 0.1.0
	 *
	 * @param array $route Validated or captured immutable route.
	 * @return array<string,mixed>|\WP_Error Result data on success, or an error on failure.
	 */
	public function validate( array $route ) {
		$test_id       = isset( $route['test_id'] ) ? absint( $route['test_id'] ) : 0;
		$type          = isset( $route['assignment_type'] ) ? sanitize_key( (string) $route['assignment_type'] ) : 'any';
		$assignment_id = isset( $route['assignment_id'] ) ? absint( $route['assignment_id'] ) : 0;
		$template_id   = isset( $route['template_id'] ) ? absint( $route['template_id'] ) : 0;
		$folder_id     = isset( $route['infinity_folder_id'] ) ? sanitize_text_field( (string) $route['infinity_folder_id'] ) : '';
		$threshold     = isset( $route['threshold'] ) ? (float) $route['threshold'] : 80;
		$course_title  = $this->clean_text( $route['course_title'] ?? '' );
		$cert_title    = $this->clean_text( $route['certificate_title'] ?? '' );
		$student_email = isset( $route['student_email_template_id'] ) ? absint( $route['student_email_template_id'] ) : 0;
		$admin_email   = isset( $route['admin_email_template_id'] ) ? absint( $route['admin_email_template_id'] ) : 0;
		$recipient     = sanitize_email( (string) ( $route['admin_recipient'] ?? '' ) );
		$route_id      = $this->route_id( $route );

		if ( $test_id < 1 || ! in_array( $type, array( 'any', 'link', 'group' ), true ) || $template_id < 1 || '' === $folder_id || $threshold < 0 || $threshold > 100 || '' === $course_title || '' === $cert_title || $student_email < 1 || $admin_email < 1 || $student_email === $admin_email || strlen( $route_id ) > 64 || ( ! empty( $route['admin_recipient'] ) && '' === $recipient ) ) {
			return new \WP_Error( 'acmb_route_invalid', __( 'A route has an invalid immutable ID or required mapping.', 'alynt-classmarker-bridge' ) );
		}

		$variable_map = $this->validate_variable_map( $route['variable_map'] ?? array() );
		if ( is_wp_error( $variable_map ) ) {
			return $variable_map;
		}

		$normalized = array(
			'schema_version'            => Alynt_ClassMarker_Bridge_Settings_Schema::VERSION,
			'route_id'                  => $route_id,
			'revision'                  => max( 1, absint( $route['revision'] ?? 1 ) ),
			'enabled'                   => ! empty( $route['enabled'] ),
			'test_id'                   => $test_id,
			'assignment_type'           => $type,
			'assignment_id'             => $assignment_id > 0 ? $assignment_id : null,
			'threshold'                 => $threshold,
			'template_id'               => $template_id,
			'course_title'              => $course_title,
			'certificate_title'         => $cert_title,
			'student_email_template_id' => $student_email,
			'admin_email_template_id'   => $admin_email,
			'admin_recipient'           => $recipient,
			'infinity_folder_id'        => $folder_id,
			'variable_map'              => $variable_map,
		);

		if ( $normalized['enabled'] ) {
			$template_check = $this->validate_acg_templates( $normalized );
			if ( is_wp_error( $template_check ) ) {
				return $template_check;
			}
		}

		return $normalized;
	}

	/**
	 * Reject ambiguous enabled selectors.
	 *
	 * @since 0.1.0
	 *
	 * @param array $routes Route collection.
	 * @return true|\WP_Error Result data on success, or an error on failure.
	 */
	public function ensure_unambiguous( array $routes ) {
		$seen = array();
		foreach ( $routes as $route ) {
			if ( empty( $route['enabled'] ) ) {
				continue;
			}
			$key = implode( ':', array( $route['test_id'], $route['assignment_type'], $route['assignment_id'] ?? 0 ) );
			if ( isset( $seen[ $key ] ) ) {
				return new \WP_Error( 'acmb_route_ambiguous', __( 'Two enabled routes use the same immutable selector.', 'alynt-classmarker-bridge' ) );
			}
			$seen[ $key ] = true;
		}
		return true;
	}

	/**
	 * @param mixed $map Candidate variable map.
	 * @return array<string, string>|\WP_Error
	 */
	private function validate_variable_map( $map ) {
		if ( ! is_array( $map ) || empty( $map ) ) {
			return new \WP_Error( 'acmb_variable_map_invalid', __( 'A route needs a non-empty variable map.', 'alynt-classmarker-bridge' ) );
		}
		$sources    = ( new Alynt_ClassMarker_Bridge_Settings_Schema() )->get_variable_sources();
		$normalized = array();
		foreach ( $map as $template_key => $source ) {
			$template_key = sanitize_key( (string) $template_key );
			if ( '' === $template_key || ! is_scalar( $source ) ) {
				return new \WP_Error( 'acmb_variable_map_invalid', __( 'A route variable map contains an invalid key or value.', 'alynt-classmarker-bridge' ) );
			}
			$source = trim( sanitize_text_field( (string) $source ) );
			if ( 0 === strpos( $source, 'constant:' ) ) {
				$constant = trim( substr( $source, 9 ) );
				if ( '' === $constant ) {
					return new \WP_Error( 'acmb_variable_map_invalid', __( 'A route variable-map constant cannot be empty.', 'alynt-classmarker-bridge' ) );
				}
				$normalized[ $template_key ] = 'constant:' . $constant;
			} elseif ( in_array( $source, $sources, true ) ) {
				$normalized[ $template_key ] = $source;
			} else {
				return new \WP_Error( 'acmb_variable_map_invalid', __( 'A route variable map references an unsupported source.', 'alynt-classmarker-bridge' ) );
			}
		}
		return $normalized;
	}

	/**
	 * Validate existing ACG objects only after its post types have registered.
	 *
	 * @param array<string, mixed> $route Route.
	 * @return true|\WP_Error
	 */
	private function validate_acg_templates( array $route ) {
		if ( ! post_type_exists( 'acg_cert_template' ) || ! post_type_exists( 'acg_email_template' ) ) {
			return new \WP_Error( 'acmb_acg_unavailable', __( 'Enable Alynt Certificate Generator before enabling this route.', 'alynt-classmarker-bridge' ) );
		}
		$template = get_post( (int) $route['template_id'] );
		if ( ! $template || 'acg_cert_template' !== $template->post_type ) {
			return new \WP_Error( 'acmb_template_invalid', __( 'The selected certificate template is unavailable.', 'alynt-classmarker-bridge' ) );
		}
		foreach ( array( 'student_email_template_id', 'admin_email_template_id' ) as $key ) {
			$email_template = get_post( (int) $route[ $key ] );
			if ( ! $email_template || 'acg_email_template' !== $email_template->post_type || ! (bool) get_post_meta( $email_template->ID, 'acg_email_enabled', true ) || (int) get_post_meta( $email_template->ID, 'acg_email_template_id', true ) !== (int) $route['template_id'] ) {
				return new \WP_Error( 'acmb_email_template_invalid', __( 'A selected email template is unavailable, disabled, or not linked to this certificate template.', 'alynt-classmarker-bridge' ) );
			}
		}
		$variables = json_decode( (string) get_post_meta( $template->ID, 'acg_template_variables', true ), true );
		$variables = is_array( $variables ) ? $variables : array();
		$known     = array();
		foreach ( $variables as $variable ) {
			if ( ! is_array( $variable ) || empty( $variable['key'] ) ) {
				continue;
			}
			$key           = (string) $variable['key'];
			$known[ $key ] = true;
			if ( ! empty( $variable['required'] ) && 'auto' !== (string) ( $variable['type'] ?? '' ) && ! array_key_exists( $key, $route['variable_map'] ) ) {
				return new \WP_Error( 'acmb_variable_map_incomplete', __( 'The route variable map does not satisfy all required certificate-template variables.', 'alynt-classmarker-bridge' ) );
			}
		}
		foreach ( array_keys( $route['variable_map'] ) as $key ) {
			if ( ! isset( $known[ $key ] ) ) {
				return new \WP_Error( 'acmb_variable_map_invalid', __( 'The route variable map contains a key not defined by the certificate template.', 'alynt-classmarker-bridge' ) );
			}
		}
		return true;
	}

	/**
	 * @param array<string, mixed> $route Candidate route.
	 */
	private function route_id( array $route ): string {
		$id = isset( $route['route_id'] ) ? sanitize_text_field( (string) $route['route_id'] ) : '';
		return '' === $id ? wp_generate_uuid4() : $id;
	}

	/**
	 * @param mixed $value Candidate string.
	 */
	private function clean_text( $value ): string {
		return trim( preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', sanitize_text_field( (string) $value ) ) );
	}
}
