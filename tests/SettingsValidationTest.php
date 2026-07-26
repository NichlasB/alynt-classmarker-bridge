<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Settings;
use PHPUnit\Framework\TestCase;

final class SettingsValidationTest extends TestCase {
	public function test_aggregate_diagnostics_are_off_by_default_and_require_opt_in(): void {
		$settings = new Alynt_ClassMarker_Bridge_Settings();

		self::assertFalse( $settings->sanitize( array() )['diagnostics_enabled'] );
		self::assertTrue( $settings->sanitize( array( 'diagnostics_enabled' => '1' ) )['diagnostics_enabled'] );
	}

	public function test_refuses_to_enable_a_route_without_all_infinity_attribute_ids(): void {
		$result = ( new Alynt_ClassMarker_Bridge_Settings() )->sanitize( array( 'admin_recipient' => 'admin@example.test', 'routes' => array( $this->enabled_route() ) ) );
		self::assertSame( array(), $result['routes'] );
	}

	public function test_saves_an_enabled_route_only_with_complete_global_dependencies(): void {
		$result = ( new Alynt_ClassMarker_Bridge_Settings() )->sanitize( array( 'admin_recipient' => 'admin@example.test', 'infinity_attributes' => array( 'student_name' => 'a', 'student_email' => 'b', 'student_notes' => 'c', 'score' => 'd', 'completed' => 'e', 'got_digital_certificate' => 'f', 'got_digital_certificate_yes_label' => 'g' ), 'routes' => array( $this->enabled_route() ) ) );
		self::assertCount( 1, $result['routes'] );
		self::assertTrue( $result['routes'][0]['enabled'] );
	}

	/** @return array<string, mixed> */
	private function enabled_route(): array {
		return array( 'enabled' => true, 'test_id' => 25, 'assignment_type' => 'link', 'assignment_id' => 44, 'template_id' => 1, 'infinity_folder_id' => 'folder', 'threshold' => 80, 'course_title' => 'Course', 'certificate_title' => 'Certificate', 'student_email_template_id' => 2, 'admin_email_template_id' => 3, 'variable_map' => array( 'student_name' => 'event.certificate_name' ) );
	}
}
