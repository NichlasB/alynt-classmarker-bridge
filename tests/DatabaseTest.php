<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Database;
use PHPUnit\Framework\TestCase;

final class DatabaseTest extends TestCase {
	public function test_schema_verification_requires_the_exact_event_table(): void {
		global $wpdb;
		$wpdb       = new Alynt_ClassMarker_Bridge_Test_Wpdb();
		$table      = 'wp_acmb_events';
		$wpdb->vars = array( $table, 'wp_other_table' );
		$method     = new ReflectionMethod( Alynt_ClassMarker_Bridge_Database::class, 'table_exists' );

		self::assertTrue( $method->invoke( null, $table ) );
		self::assertFalse( $method->invoke( null, $table ) );
		self::assertStringContainsString( 'SHOW TABLES LIKE', $wpdb->last_prepared_query );
	}
}
