<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Fixture_Runner;
use PHPUnit\Framework\TestCase;

final class FixtureRunnerTest extends TestCase {
	public function test_builds_a_supported_signed_fixture_shape_without_a_certificate_name(): void {
		$payload = ( new Alynt_ClassMarker_Bridge_Fixture_Runner() )->payload(
			array(
				'test-id'        => '2439664',
				'link-id'        => '1645540',
				'link-result-id' => '991001',
				'percentage'     => '80',
				'email'          => 'acmb-fixture-clinical@example.test',
			)
		);

		self::assertSame( 'live', $payload['payload_status'] );
		self::assertSame( 'single_user_test_results_link', $payload['payload_type'] );
		self::assertSame( 2439664, $payload['test']['test_id'] );
		self::assertSame( 1645540, $payload['link']['link_id'] );
		self::assertSame( 991001, $payload['result']['link_result_id'] );
		self::assertSame( 80.0, $payload['result']['percentage'] );
		self::assertArrayNotHasKey( 'extra_info2_answer', $payload['result'] );
	}

	public function test_includes_an_explicit_certificate_name_when_requested(): void {
		$payload = ( new Alynt_ClassMarker_Bridge_Fixture_Runner() )->payload(
			array(
				'test-id'          => '1',
				'link-id'          => '2',
				'link-result-id'   => '3',
				'percentage'       => '100',
				'email'            => 'acmb-fixture-name@example.test',
				'certificate-name' => 'Fixture Name',
			)
		);

		self::assertSame( 'Fixture Name', $payload['result']['extra_info2_answer'] );
	}
}
