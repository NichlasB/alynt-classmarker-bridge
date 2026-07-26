<?php
/**
 * Deterministic ClassMarker grading and pass-threshold evaluator.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic ClassMarker grading and pass-threshold evaluator.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Eligibility_Evaluator {
	/**
	 * Return the next overall state without considering external stages.
	 *
	 * @since 0.1.0
	 *
	 * @param array $event Stored or normalized event data.
	 * @param array $route Validated or captured immutable route.
	 * @param bool $certificate_issued Whether certificate issuance already succeeded.
	 * @return string Resolved string value.
	 */
	public function evaluate( array $event, array $route, bool $certificate_issued ): string {
		if ( 'no' !== (string) ( $event['requires_grading'] ?? '' ) ) {
			return 'awaiting_grading';
		}
		if ( (float) ( $event['percentage'] ?? 0 ) < (float) ( $route['threshold'] ?? 80 ) ) {
			return $certificate_issued ? 'review_required' : 'not_qualified';
		}
		return 'qualified';
	}
}
