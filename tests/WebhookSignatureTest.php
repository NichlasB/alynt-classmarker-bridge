<?php
declare( strict_types=1 );

use Alynt\ClassMarkerBridge\Alynt_ClassMarker_Bridge_Rest_Api;
use PHPUnit\Framework\TestCase;

final class WebhookSignatureTest extends TestCase {
	public function test_accepts_the_exact_raw_body_hmac_and_rejects_tampering(): void {
		$raw = '{"payload_status":"verify"}';
		$signature = base64_encode( hash_hmac( 'sha256', $raw, ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET, true ) );
		self::assertTrue( Alynt_ClassMarker_Bridge_Rest_Api::verify_hmac( $raw, $signature, ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET ) );
		self::assertFalse( Alynt_ClassMarker_Bridge_Rest_Api::verify_hmac( $raw . ' ', $signature, ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET ) );
		self::assertFalse( Alynt_ClassMarker_Bridge_Rest_Api::verify_hmac( $raw, 'invalid', ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET ) );
		self::assertFalse( Alynt_ClassMarker_Bridge_Rest_Api::verify_hmac( $raw, $signature, '' ) );
	}

	public function test_receiver_acknowledges_verification_without_creating_an_event(): void {
		$raw = '{"payload_status":"verify"}';
		$response = ( new Alynt_ClassMarker_Bridge_Rest_Api() )->receive( $this->request( $raw ) );

		self::assertInstanceOf( WP_REST_Response::class, $response );
		self::assertSame( 200, $response->get_status() );
		self::assertSame( array( 'status' => 'verified' ), $response->get_data() );
	}

	public function test_receiver_rejects_unsupported_status_and_non_json_body(): void {
		$raw = '{"payload_status":"draft"}';
		$response = ( new Alynt_ClassMarker_Bridge_Rest_Api() )->receive( $this->request( $raw ) );
		self::assertInstanceOf( WP_Error::class, $response );
		self::assertSame( 'acmb_payload_status_invalid', $response->get_error_code() );
		self::assertSame( 400, $response->get_error_data()['status'] );

		$response = ( new Alynt_ClassMarker_Bridge_Rest_Api() )->receive( $this->request( $raw, 'text/plain' ) );
		self::assertInstanceOf( WP_Error::class, $response );
		self::assertSame( 'acmb_content_type_invalid', $response->get_error_code() );

		$response = ( new Alynt_ClassMarker_Bridge_Rest_Api() )->receive( $this->request( $raw, 'application/jsonp' ) );
		self::assertInstanceOf( WP_Error::class, $response );
		self::assertSame( 'acmb_content_type_invalid', $response->get_error_code() );

		$response = ( new Alynt_ClassMarker_Bridge_Rest_Api() )->receive( $this->request( $raw, 'application/json; charset=utf-8' ) );
		self::assertInstanceOf( WP_Error::class, $response );
		self::assertSame( 'acmb_payload_status_invalid', $response->get_error_code() );
	}

	public function test_receiver_rejects_an_oversized_body_before_processing(): void {
		$response = ( new Alynt_ClassMarker_Bridge_Rest_Api() )->receive( $this->request( str_repeat( 'a', 65537 ) ) );

		self::assertInstanceOf( WP_Error::class, $response );
		self::assertSame( 'acmb_payload_too_large', $response->get_error_code() );
		self::assertSame( 413, $response->get_error_data()['status'] );
	}

	private function request( string $raw, string $content_type = 'application/json' ): WP_REST_Request {
		return new WP_REST_Request(
			$raw,
			array(
				'content-type' => $content_type,
				'x-classmarker-hmac-sha256' => base64_encode( hash_hmac( 'sha256', $raw, ALYNT_CLASSMARKER_BRIDGE_CLASSMARKER_SECRET, true ) ),
			)
		);
	}
}
