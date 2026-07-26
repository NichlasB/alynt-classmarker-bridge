<?php
/**
 * Bridge settings and safe configuration UI.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Bridge settings and safe configuration UI.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Settings {
	/**
	 * Register option sanitization and privileged export handling.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function register_settings(): void {
		register_setting(
			'alynt_classmarker_bridge',
			ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION,
			array( 'sanitize_callback' => array( $this, 'sanitize' ) )
		);
		add_action( 'admin_post_acmb_export_routes', array( $this, 'export_routes' ) );
	}

	/**
	 * Register the settings page at the appropriate WordPress admin hook.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function register_page(): void {
		add_options_page(
			__( 'ClassMarker Bridge', 'alynt-classmarker-bridge' ),
			__( 'ClassMarker Bridge', 'alynt-classmarker-bridge' ),
			'manage_options',
			'alynt-classmarker-bridge',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Validate and normalize submitted bridge settings.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed $input Submitted settings data.
	 * @return array<string,mixed> Method result.
	 */
	public function sanitize( $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$schema   = new Alynt_ClassMarker_Bridge_Settings_Schema();
		$current  = wp_parse_args( get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ), $schema->get_defaults() );
		$settings = array(
			'schema_version'        => Alynt_ClassMarker_Bridge_Settings_Schema::VERSION,
			'default_threshold'     => min( 100, max( 0, (float) ( $input['default_threshold'] ?? $current['default_threshold'] ) ) ),
			'event_retention_days'  => min( 730, max( 30, absint( $input['event_retention_days'] ?? $current['event_retention_days'] ) ) ),
			'diagnostics_enabled'   => ! empty( $input['diagnostics_enabled'] ),
			'document_number_seed'  => isset( $input['document_number_seed'] ) && '' !== (string) $input['document_number_seed'] ? absint( $input['document_number_seed'] ) : null,
			'seed_confirmed'        => ! empty( $input['seed_confirmed'] ),
			'admin_recipient'       => $this->sanitize_optional_email( $input['admin_recipient'] ?? '' ),
			'infinity_workspace_id' => sanitize_text_field( (string) ( $input['infinity_workspace_id'] ?? $current['infinity_workspace_id'] ) ),
			'infinity_board_id'     => sanitize_text_field( (string) ( $input['infinity_board_id'] ?? $current['infinity_board_id'] ) ),
			'infinity_api_version'  => sanitize_text_field( (string) ( $input['infinity_api_version'] ?? $current['infinity_api_version'] ) ),
			'infinity_attributes'   => $this->sanitize_attribute_map( $this->decode_attribute_map( $input, $current['infinity_attributes'] ) ),
		);

		if ( '' === $settings['admin_recipient'] && ! empty( $input['admin_recipient'] ) ) {
			add_settings_error( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, 'acmb_admin_recipient', __( 'The administrator recipient is not a valid email address.', 'alynt-classmarker-bridge' ) );
			return $current;
		}
		if ( '' === $settings['infinity_workspace_id'] || '' === $settings['infinity_board_id'] || '' === $settings['infinity_api_version'] ) {
			add_settings_error( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, 'acmb_infinity_metadata', __( 'Infinity connection metadata is incomplete.', 'alynt-classmarker-bridge' ) );
			return $current;
		}

		$routes = $this->decode_routes( $input );
		if ( is_wp_error( $routes ) ) {
			add_settings_error( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, $routes->get_error_code(), $routes->get_error_message() );
			return $current;
		}
		$normalized = $this->validate_routes( $routes, $settings );
		if ( is_wp_error( $normalized ) ) {
			add_settings_error( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, $normalized->get_error_code(), $normalized->get_error_message() );
			return $current;
		}
		$settings['routes'] = $normalized;
		return $settings;
	}

	/**
	 * @param array<int, array<string, mixed>> $routes Submitted routes.
	 * @param array<string, mixed>             $settings Sanitized global settings.
	 * @return array<int, array<string, mixed>>|\WP_Error
	 */
	private function validate_routes( array $routes, array $settings ) {
		$validator  = new Alynt_ClassMarker_Bridge_Route_Validator();
		$normalized = array();
		$route_ids  = array();
		foreach ( $routes as $route ) {
			$validated = $validator->validate( $route );
			if ( is_wp_error( $validated ) ) {
				return $validated;
			}
			if ( isset( $route_ids[ $validated['route_id'] ] ) ) {
				return new \WP_Error( 'acmb_route_id_duplicate', __( 'Each route must have a unique route ID.', 'alynt-classmarker-bridge' ) );
			}
			$route_ids[ $validated['route_id'] ] = true;
			$normalized[]                        = $validated;
		}
		$unique = $validator->ensure_unambiguous( $normalized );
		if ( is_wp_error( $unique ) ) {
			return $unique;
		}
		$dependencies = $this->validate_enabled_route_dependencies( $normalized, $settings );
		if ( is_wp_error( $dependencies ) ) {
			return $dependencies;
		}
		return $normalized;
	}

	/**
	 * Render the capability-protected administrator page.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$schema   = new Alynt_ClassMarker_Bridge_Settings_Schema();
		$settings = wp_parse_args( get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ), $schema->get_defaults() );
		$endpoint = rest_url( 'alynt-classmarker-bridge/v1/results' );
		$this->render_form( $settings, $endpoint );
	}

	/** @param array<string, mixed> $settings */
	private function render_form( array $settings, string $endpoint ): void {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'ClassMarker Bridge', 'alynt-classmarker-bridge' ); ?></h1>
			<?php settings_errors( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION ); ?>
			<hr class="wp-header-end">
			<p><?php esc_html_e( 'Use server constants for credentials. This page stores only non-secret configuration and immutable route mappings.', 'alynt-classmarker-bridge' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'alynt_classmarker_bridge' ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Webhook endpoint', 'alynt-classmarker-bridge' ); ?></th><td><code><?php echo esc_html( $endpoint ); ?></code><p class="description"><?php esc_html_e( 'Copy this URL into each approved ClassMarker test assignment. Do not add credentials to the URL.', 'alynt-classmarker-bridge' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'ClassMarker secret', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( $this->secret_status( 'ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET' ) ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Infinity token', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( $this->secret_status( 'ALYNT_CLASSMARKER_BRIDGE_INFINITY_TOKEN' ) ); ?></td></tr>
					<tr><th scope="row"><label for="acmb-threshold"><?php esc_html_e( 'Default pass threshold', 'alynt-classmarker-bridge' ); ?></label></th><td><input id="acmb-threshold" name="alynt_classmarker_bridge_settings[default_threshold]" type="number" min="0" max="100" step="0.01" value="<?php echo esc_attr( $settings['default_threshold'] ); ?>" /></td></tr>
					<tr><th scope="row"><label for="acmb-admin-recipient"><?php esc_html_e( 'Administrator recipient', 'alynt-classmarker-bridge' ); ?></label></th><td><input id="acmb-admin-recipient" name="alynt_classmarker_bridge_settings[admin_recipient]" type="email" class="regular-text" value="<?php echo esc_attr( $settings['admin_recipient'] ); ?>" /><p class="description"><?php esc_html_e( 'Required before enabled routes without a route-specific recipient can send the administrator certificate copy or exception notices.', 'alynt-classmarker-bridge' ); ?></p></td></tr>
					<tr><th scope="row"><label for="acmb-retention"><?php esc_html_e( 'Event retention days', 'alynt-classmarker-bridge' ); ?></label></th><td><input id="acmb-retention" name="alynt_classmarker_bridge_settings[event_retention_days]" type="number" min="30" max="730" value="<?php echo esc_attr( $settings['event_retention_days'] ); ?>" /></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Aggregate diagnostics', 'alynt-classmarker-bridge' ); ?></th><td><label for="acmb-diagnostics"><input id="acmb-diagnostics" name="alynt_classmarker_bridge_settings[diagnostics_enabled]" type="checkbox" value="1" <?php checked( ! empty( $settings['diagnostics_enabled'] ) ); ?> /> <?php esc_html_e( 'Enable the administrator health panel and safe JSON health export.', 'alynt-classmarker-bridge' ); ?></label><p class="description"><?php esc_html_e( 'Off by default. Reports contain aggregate counts and environment readiness only—never event identifiers, names, email addresses, payloads, routes, error messages, or credentials. The operational event ledger and retention continue either way.', 'alynt-classmarker-bridge' ); ?></p></td></tr>
					<tr><th scope="row"><label for="acmb-seed"><?php esc_html_e( 'Last Pabbly document number', 'alynt-classmarker-bridge' ); ?></label></th><td><input id="acmb-seed" name="alynt_classmarker_bridge_settings[document_number_seed]" type="number" min="0" step="1" value="<?php echo esc_attr( $settings['document_number_seed'] ); ?>" /><label><input name="alynt_classmarker_bridge_settings[seed_confirmed]" type="checkbox" value="1" <?php checked( ! empty( $settings['seed_confirmed'] ) ); ?> /> <?php esc_html_e( 'I have verified this cutover value.', 'alynt-classmarker-bridge' ); ?></label><p class="description"><?php esc_html_e( 'An enabled route cannot issue certificates until this seed is explicitly confirmed.', 'alynt-classmarker-bridge' ); ?></p></td></tr>
					<tr><th scope="row"><label for="acmb-workspace"><?php esc_html_e( 'Infinity workspace ID', 'alynt-classmarker-bridge' ); ?></label></th><td><input id="acmb-workspace" name="alynt_classmarker_bridge_settings[infinity_workspace_id]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['infinity_workspace_id'] ); ?>" /></td></tr>
					<tr><th scope="row"><label for="acmb-board"><?php esc_html_e( 'Infinity board ID', 'alynt-classmarker-bridge' ); ?></label></th><td><input id="acmb-board" name="alynt_classmarker_bridge_settings[infinity_board_id]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['infinity_board_id'] ); ?>" /></td></tr>
					<tr><th scope="row"><label for="acmb-api-version"><?php esc_html_e( 'Infinity API version', 'alynt-classmarker-bridge' ); ?></label></th><td><input id="acmb-api-version" name="alynt_classmarker_bridge_settings[infinity_api_version]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['infinity_api_version'] ); ?>" /></td></tr>
					<tr><th scope="row"><label for="acmb-attributes"><?php esc_html_e( 'Infinity attribute map (JSON)', 'alynt-classmarker-bridge' ); ?></label></th><td><textarea id="acmb-attributes" name="alynt_classmarker_bridge_settings[infinity_attributes_json]" class="large-text code" rows="7" aria-describedby="acmb-attributes-help"><?php echo esc_textarea( wp_json_encode( $settings['infinity_attributes'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></textarea><p id="acmb-attributes-help" class="description"><?php esc_html_e( 'Provide only validated immutable attribute IDs and the Yes-label ID. This is non-secret metadata; the Infinity token remains a server constant.', 'alynt-classmarker-bridge' ); ?></p></td></tr>
					<tr><th scope="row"><label for="acmb-routes"><?php esc_html_e( 'Route mappings (JSON)', 'alynt-classmarker-bridge' ); ?></label></th><td><textarea id="acmb-routes" name="alynt_classmarker_bridge_settings[routes_json]" class="large-text code" rows="18" aria-describedby="acmb-routes-help"><?php echo esc_textarea( wp_json_encode( $settings['routes'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></textarea><p id="acmb-routes-help" class="description"><?php esc_html_e( 'Routes use immutable ClassMarker IDs only. The import excludes secrets; invalid or ambiguous routes are rejected without replacing saved settings.', 'alynt-classmarker-bridge' ); ?></p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=acmb_export_routes' ), 'acmb_export_routes' ) ); ?>"><?php esc_html_e( 'Download safe route export', 'alynt-classmarker-bridge' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * Export non-secret route and Infinity mapping data as JSON.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function export_routes(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to export bridge mappings.', 'alynt-classmarker-bridge' ), 403 );
		}
		check_admin_referer( 'acmb_export_routes' );
		$settings = wp_parse_args( get_option( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, array() ), ( new Alynt_ClassMarker_Bridge_Settings_Schema() )->get_defaults() );
		$export   = array(
			'schema_version'        => Alynt_ClassMarker_Bridge_Settings_Schema::VERSION,
			'default_threshold'     => $settings['default_threshold'],
			'event_retention_days'  => $settings['event_retention_days'],
			'document_number_seed'  => $settings['document_number_seed'],
			'seed_confirmed'        => $settings['seed_confirmed'],
			'infinity_workspace_id' => $settings['infinity_workspace_id'],
			'infinity_board_id'     => $settings['infinity_board_id'],
			'infinity_api_version'  => $settings['infinity_api_version'],
			'infinity_attributes'   => $settings['infinity_attributes'],
			'routes'                => $settings['routes'],
		);
		wp_send_json( $export, 200 );
	}

	/** @param mixed $value */
	private function sanitize_optional_email( $value ): string {
		return sanitize_email( (string) $value );
	}

	/** @param mixed $map @return array<string, string> */
	private function sanitize_attribute_map( $map ): array {
		if ( ! is_array( $map ) ) {
			return array();
		}
		$allowed = array( 'student_name', 'student_email', 'student_notes', 'score', 'completed', 'got_digital_certificate', 'got_digital_certificate_yes_label' );
		$clean   = array();
		foreach ( $allowed as $key ) {
			if ( isset( $map[ $key ] ) && is_scalar( $map[ $key ] ) ) {
				$clean[ $key ] = sanitize_text_field( (string) $map[ $key ] );
			}
		}
		return $clean;
	}

	/** @param array<string, mixed> $input @param mixed $fallback @return mixed */
	private function decode_attribute_map( array $input, $fallback ) {
		if ( ! isset( $input['infinity_attributes_json'] ) ) {
			return $input['infinity_attributes'] ?? $fallback;
		}
		$json = trim( (string) $input['infinity_attributes_json'] );
		if ( '' === $json ) {
			return array();
		}
		$decoded = json_decode( $json, true );
		if ( ! is_array( $decoded ) ) {
			add_settings_error( ALYNT_CLASSMARKER_BRIDGE_SETTINGS_OPTION, 'acmb_infinity_attributes_invalid', __( 'Infinity attribute mapping must be a JSON object.', 'alynt-classmarker-bridge' ) );
			return $fallback;
		}
		return $decoded;
	}

	/** @param array<string, mixed> $input @return array<int, array<string, mixed>>|\WP_Error */
	private function decode_routes( array $input ) {
		if ( ! isset( $input['routes_json'] ) ) {
			return isset( $input['routes'] ) && is_array( $input['routes'] ) ? $input['routes'] : array();
		}
		$json = trim( (string) $input['routes_json'] );
		if ( '' === $json ) {
			return array();
		}
		$routes = json_decode( $json, true );
		return is_array( $routes ) && $this->is_list( $routes ) ? $routes : new \WP_Error( 'acmb_routes_json_invalid', __( 'Route mappings must be a JSON array.', 'alynt-classmarker-bridge' ) );
	}

	private function secret_status( string $constant ): string {
		if ( defined( $constant ) && '' !== (string) constant( $constant ) ) {
			return __( 'Configured by a server constant.', 'alynt-classmarker-bridge' );
		}
		/* translators: %s: required wp-config.php constant name. */
		return sprintf( __( 'Not configured. Define %s in wp-config.php.', 'alynt-classmarker-bridge' ), $constant );
	}

	/**
	 * Ensure enabled routes cannot save before their global dependencies exist.
	 *
	 * @param array<int, array<string, mixed>> $routes Normalized routes.
	 * @param array<string, mixed>              $settings Sanitized settings.
	 * @return true|\WP_Error
	 */
	private function validate_enabled_route_dependencies( array $routes, array $settings ) {
		$enabled = array_filter(
			$routes,
			static function ( array $route ): bool {
				return ! empty( $route['enabled'] );
			}
		);
		if ( empty( $enabled ) ) {
			return true;
		}
		$required = array( 'student_name', 'student_email', 'student_notes', 'score', 'completed', 'got_digital_certificate', 'got_digital_certificate_yes_label' );
		foreach ( $required as $key ) {
			if ( empty( $settings['infinity_attributes'][ $key ] ) ) {
				return new \WP_Error( 'acmb_infinity_mapping_invalid', __( 'An enabled route requires a complete validated Infinity attribute map.', 'alynt-classmarker-bridge' ) );
			}
		}
		foreach ( $enabled as $route ) {
			if ( '' === (string) $route['admin_recipient'] && '' === (string) $settings['admin_recipient'] ) {
				return new \WP_Error( 'acmb_admin_recipient_missing', __( 'An enabled route requires a global or route-specific administrator recipient.', 'alynt-classmarker-bridge' ) );
			}
		}
		return true;
	}

	/**
	 * PHP 7.4-compatible list check.
	 *
	 * @param array<mixed> $value Candidate array.
	 */
	private function is_list( array $value ): bool {
		$expected = 0;
		foreach ( array_keys( $value ) as $key ) {
			if ( $expected !== $key ) {
				return false;
			}
			++$expected;
		}
		return true;
	}
}
