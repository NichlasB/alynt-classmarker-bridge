<?php
/**
 * Central bridge settings schema.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Central bridge settings schema.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Settings_Schema {
	public const VERSION = '1';

	/**
	 * Return safe defaults. Provider secrets intentionally never belong here.
	 *
	 * @since 0.1.0
	 * @return array<string,mixed> Method result.
	 */
	public function get_defaults(): array {
		return array(
			'schema_version'        => self::VERSION,
			'default_threshold'     => 80,
			'event_retention_days'  => 180,
			'diagnostics_enabled'   => false,
			'document_number_seed'  => null,
			'seed_confirmed'        => false,
			'admin_recipient'       => '',
			'infinity_workspace_id' => '7988',
			'infinity_board_id'     => 'SXbQeoRaeCt',
			'infinity_api_version'  => '2.1.0',
			'infinity_attributes'   => array(),
			'routes'                => array(),
		);
	}

	/**
	 * Return the only supported declarative value sources for a route mapping.
	 *
	 * @since 0.1.0
	 * @return string[] Method result.
	 */
	public function get_variable_sources(): array {
		return array(
			'event.certificate_name',
			'event.email',
			'event.first_name',
			'event.last_name',
			'event.percentage',
			'event.test_id',
			'event.assignment_id',
			'route.course_title',
			'route.certificate_title',
			'sequence.document_number',
			'date.completed_long',
			'date.completed_mmddyy',
		);
	}
}
