<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Activator;
use PHPUnit\Framework\TestCase;

final class ActivatorTest extends TestCase {
	public function test_missing_required_dependencies_are_detected_before_activation(): void {
		self::assertFalse( Alynt_ClassMarker_Bridge_Activator::dependencies_met() );
	}
}
