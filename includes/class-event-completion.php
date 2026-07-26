<?php
/**
 * Shared event-stage completion policy.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Shared event-stage completion policy.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Event_Completion {
	/**
	 * Determine whether every downstream event stage succeeded.
	 *
	 * @since 0.1.0
	 *
	 * @param array $event Stored or normalized event data.
	 * @return bool Whether the operation succeeded.
	 */
	public static function all_stages_succeeded( ?array $event ): bool {
		return is_array( $event ) && 'succeeded' === (string) $event['certificate_status'] && 'succeeded' === (string) $event['student_email_status'] && 'succeeded' === (string) $event['admin_email_status'] && 'succeeded' === (string) $event['infinity_status'];
	}
}
