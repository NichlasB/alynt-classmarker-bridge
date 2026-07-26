<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Route_Validator;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Route_Resolver;
use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Variable_Resolver;
use PHPUnit\Framework\TestCase;

final class RouteAndVariableTest extends TestCase {
	public function test_rejects_unsafe_variable_source(): void {
		$route = $this->route();
		$route['variable_map'] = array( 'student_name' => 'php:system()' );
		$result = ( new Alynt_ClassMarker_Bridge_Route_Validator() )->validate( $route );
		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_variable_map_invalid', $result->get_error_code() );
	}

	public function test_resolves_only_declarative_values_in_wordpress_timezone(): void {
		$route = $this->route();
		$route['variable_map'] = array( 'student_name' => 'event.certificate_name', 'course' => 'route.course_title', 'number' => 'sequence.document_number', 'date' => 'date.completed_mmddyy' );
		$values = ( new Alynt_ClassMarker_Bridge_Variable_Resolver() )->resolve( array( 'certificate_name' => 'Ada Lovelace', 'time_finished' => 1700000010 ), $route, 42 );
		self::assertSame( array( 'student_name' => 'Ada Lovelace', 'course' => 'Course', 'number' => '42', 'date' => '11/14/23' ), $values );
	}

	public function test_prefers_exact_assignment_then_type_then_any(): void {
		$routes = array(
			array( 'enabled' => true, 'route_id' => 'any', 'test_id' => 25, 'assignment_type' => 'any', 'assignment_id' => null ),
			array( 'enabled' => true, 'route_id' => 'type', 'test_id' => 25, 'assignment_type' => 'link', 'assignment_id' => null ),
			array( 'enabled' => true, 'route_id' => 'exact', 'test_id' => 25, 'assignment_type' => 'link', 'assignment_id' => 44 ),
		);
		$resolver = new Alynt_ClassMarker_Bridge_Route_Resolver();
		self::assertSame( 'exact', $resolver->resolve( $routes, array( 'test_id' => 25, 'assignment_type' => 'link', 'assignment_id' => 44 ) )['route_id'] );
		self::assertSame( 'type', $resolver->resolve( $routes, array( 'test_id' => 25, 'assignment_type' => 'link', 'assignment_id' => 99 ) )['route_id'] );
		self::assertSame( 'any', $resolver->resolve( $routes, array( 'test_id' => 25, 'assignment_type' => 'group', 'assignment_id' => 99 ) )['route_id'] );
	}

	public function test_allows_an_assignment_type_route_without_an_assignment_id(): void {
		$route = $this->route();
		unset( $route['assignment_id'] );
		$result = ( new Alynt_ClassMarker_Bridge_Route_Validator() )->validate( $route );
		self::assertFalse( is_wp_error( $result ) );
		self::assertNull( $result['assignment_id'] );
	}

	public function test_rejects_a_route_identity_that_exceeds_its_database_column(): void {
		$route             = $this->route();
		$route['route_id'] = str_repeat( 'r', 65 );
		$result            = ( new Alynt_ClassMarker_Bridge_Route_Validator() )->validate( $route );

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'acmb_route_invalid', $result->get_error_code() );
	}

	/** @return array<string, mixed> */
	private function route(): array {
		return array( 'test_id' => 25, 'assignment_type' => 'link', 'assignment_id' => 44, 'template_id' => 1, 'infinity_folder_id' => 'folder', 'threshold' => 80, 'course_title' => 'Course', 'certificate_title' => 'Certificate', 'student_email_template_id' => 2, 'admin_email_template_id' => 3, 'variable_map' => array( 'student_name' => 'event.certificate_name' ) );
	}
}
