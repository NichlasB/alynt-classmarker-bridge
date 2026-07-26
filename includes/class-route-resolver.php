<?php
/**
 * Deterministic immutable ClassMarker route precedence resolver.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic immutable ClassMarker route precedence resolver.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Route_Resolver {
	/**
	 * Resolve exact assignment, assignment-type, then test-wide routes.
	 *
	 * @since 0.1.0
	 *
	 * @param array $routes Route collection.
	 * @param array $event Stored or normalized event data.
	 * @return array<string,mixed>|null Method result.
	 */
	public function resolve( array $routes, array $event ): ?array {
		$candidates = array();
		foreach ( $routes as $route ) {
			if ( ! is_array( $route ) || empty( $route['enabled'] ) || (int) $route['test_id'] !== (int) $event['test_id'] ) {
				continue;
			}
			$type = (string) ( $route['assignment_type'] ?? 'any' );
			if ( 'any' === $type ) {
				$candidates[1][] = $route;
			} elseif ( $type === (string) $event['assignment_type'] && empty( $route['assignment_id'] ) ) {
				$candidates[2][] = $route;
			} elseif ( $type === (string) $event['assignment_type'] && (int) $route['assignment_id'] === (int) $event['assignment_id'] ) {
				$candidates[3][] = $route;
			}
		}
		foreach ( array( 3, 2, 1 ) as $precedence ) {
			if ( 1 === count( $candidates[ $precedence ] ?? array() ) ) {
				return $candidates[ $precedence ][0];
			}
		}
		return null;
	}
}
