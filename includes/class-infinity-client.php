<?php
/**
 * Constrained StartInfinity HTTP client and idempotent upsert service.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Constrained StartInfinity HTTP client and idempotent upsert service.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Infinity_Client {
	private const API_BASE = 'https://app.startinfinity.com/api/v2';
	private const TIMEOUT  = 15;
	/** @var string|null Test-only override; production resolves the server constant. */
	private $token_override;

	/**
	 * Initialize the service.
	 *
	 * @since 0.1.0
	 *
	 * @param string|null $token_override Optional test-only Infinity token override.
	 */
	public function __construct( ?string $token_override = null ) {
		$this->token_override = $token_override;
	}

	/**
	 * Reconcile one certificate event with the approved Infinity folder.
	 *
	 * @since 0.1.0
	 *
	 * @param array $event Stored or normalized event data.
	 * @param array $data Normalized event snapshot.
	 * @param array $route Validated or captured immutable route.
	 * @param array $settings Sanitized bridge settings.
	 * @return array<string,string>|\WP_Error Result data on success, or an error on failure.
	 */
	public function sync( array $event, array $data, array $route, array $settings ) {
		$context = $this->connection_context( $route, $settings );
		if ( is_wp_error( $context ) ) {
			return $context;
		}
		$attributes = $context['attributes'];
		$values     = $this->values( $data, $attributes );
		if ( ! empty( $event['infinity_item_id'] ) ) {
			return $this->update_item( (string) $event['infinity_item_id'], $values, $context );
		}
		$matches = $this->find_by_email( (string) $data['email'], $context );
		if ( is_wp_error( $matches ) ) {
			return $matches;
		}
		if ( 1 === count( $matches ) ) {
			return $this->update_item( (string) $matches[0]['id'], $values, $context );
		}
		if ( count( $matches ) > 1 ) {
			return $this->error( 'acmb_infinity_email_ambiguous', __( 'More than one Infinity item matches the student email.', 'alynt-classmarker-bridge' ), false );
		}
		return $this->create_item( $values, $context );
	}

	/**
	 * @param array<string, mixed> $route Captured route.
	 * @param array<string, mixed> $settings Safe bridge settings.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function connection_context( array $route, array $settings ) {
		$token      = null !== $this->token_override ? $this->token_override : ( defined( 'ALYNT_CLASSMARKER_BRIDGE_INFINITY_TOKEN' ) ? (string) ALYNT_CLASSMARKER_BRIDGE_INFINITY_TOKEN : '' );
		$attributes = isset( $settings['infinity_attributes'] ) && is_array( $settings['infinity_attributes'] ) ? $settings['infinity_attributes'] : array();
		$required   = array( 'student_name', 'student_email', 'student_notes', 'score', 'completed', 'got_digital_certificate', 'got_digital_certificate_yes_label' );
		foreach ( $required as $key ) {
			if ( empty( $attributes[ $key ] ) ) {
				return $this->error( 'acmb_infinity_mapping_invalid', __( 'Infinity attribute mappings are incomplete.', 'alynt-classmarker-bridge' ), false );
			}
		}
		if ( '' === $token ) {
			return $this->error( 'acmb_infinity_token_missing', __( 'Infinity is not configured with a server-side token.', 'alynt-classmarker-bridge' ), false );
		}
		$workspace = sanitize_text_field( (string) ( $settings['infinity_workspace_id'] ?? '' ) );
		$board     = sanitize_text_field( (string) ( $settings['infinity_board_id'] ?? '' ) );
		$folder    = sanitize_text_field( (string) ( $route['infinity_folder_id'] ?? '' ) );
		if ( '' === $workspace || '' === $board || '' === $folder ) {
			return $this->error( 'acmb_infinity_mapping_invalid', __( 'Infinity workspace, board, or folder mapping is missing.', 'alynt-classmarker-bridge' ), false );
		}
		return compact( 'attributes', 'workspace', 'board', 'folder', 'token', 'settings' );
	}

	/** @param array<int, array<string, mixed>> $values @param array<string, mixed> $context @return array<string, string>|\WP_Error */
	private function update_item( string $item_id, array $values, array $context ) {
		$response = $this->request( 'PUT', '/items/' . rawurlencode( $item_id ), array( 'values' => $this->update_values( $values, $context['attributes'] ) ), $context );
		return is_wp_error( $response ) ? $response : array(
			'item_id'   => $item_id,
			'operation' => 'updated',
		);
	}

	/** @param array<int, array<string, mixed>> $values @param array<string, mixed> $context @return array<string, string>|\WP_Error */
	private function create_item( array $values, array $context ) {
		$response = $this->request(
			'POST',
			'/items',
			array(
				'folder_id' => $context['folder'],
				'values'    => $values,
			),
			$context
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$item_id = isset( $response['id'] ) ? sanitize_text_field( (string) $response['id'] ) : '';
		return '' !== $item_id ? array(
			'item_id'   => $item_id,
			'operation' => 'created',
		) : $this->error( 'acmb_infinity_response_invalid', __( 'Infinity did not return an item identity.', 'alynt-classmarker-bridge' ), false );
	}

	/** @param array<string, mixed> $context @return array<string, mixed>|\WP_Error */
	private function request( string $method, string $path, array $body, array $context ) {
		$url = self::API_BASE . '/workspaces/' . rawurlencode( $context['workspace'] ) . '/boards/' . rawurlencode( $context['board'] ) . $path;
		try {
			$response = wp_remote_request(
				$url,
				array(
					'method'      => $method,
					'timeout'     => self::TIMEOUT,
					'redirection' => 0,
					'sslverify'   => true,
					'headers'     => array(
						'Authorization' => 'Bearer ' . $context['token'],
						'Content-Type'  => 'application/json',
						'Accept'        => 'application/json',
						'X-API-Version' => sanitize_text_field( (string) $context['settings']['infinity_api_version'] ),
					),
					'body'        => '' === $method || 'GET' === $method ? null : wp_json_encode( $body ),
				)
			);
		} catch ( \Throwable $error ) {
			return $this->error( 'acmb_infinity_transport_failed', __( 'Infinity could not be reached.', 'alynt-classmarker-bridge' ), true );
		}
		if ( is_wp_error( $response ) ) {
			return $this->error( 'acmb_infinity_transport_failed', __( 'Infinity could not be reached.', 'alynt-classmarker-bridge' ), true );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$json   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $status < 200 || $status > 299 || ! is_array( $json ) ) {
			return $this->error( 'acmb_infinity_http_' . $status, __( 'Infinity rejected the request or returned an invalid response.', 'alynt-classmarker-bridge' ), 408 === $status || 429 === $status || $status >= 500 );
		}
		return $json;
	}

	/** @param array<string, mixed> $context @return array<int, array<string, mixed>>|\WP_Error */
	private function find_by_email( string $email, array $context ) {
		$matches = array();
		$after   = '';
		for ( $page = 0; $page < 100; ++$page ) {
			$query = array(
				'limit'          => 100,
				'sort_by'        => 'id',
				'sort_direction' => 'asc',
				'expand[]'       => 'values',
				'folder_id'      => $context['folder'],
			);
			if ( '' !== $after ) {
				$query['after'] = $after;
			}
			$response = $this->request( 'GET', '/items?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ), array(), $context );
			if ( is_wp_error( $response ) ) {
				return $response;
			}
			$items = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : $response;
			if ( ! $this->is_list( $items ) ) {
				return $this->error( 'acmb_infinity_response_invalid', __( 'Infinity returned an unexpected item list.', 'alynt-classmarker-bridge' ), false );
			}
			foreach ( $items as $item ) {
				if ( is_array( $item ) && $this->item_email( $item, (string) $context['attributes']['student_email'] ) === strtolower( $email ) ) {
					$matches[] = $item;
				}
			}
			if ( empty( $response['has_more'] ) ) {
				break;
			}
			$after = isset( $response['after'] ) ? sanitize_text_field( (string) $response['after'] ) : '';
			if ( '' === $after ) {
				return $this->error( 'acmb_infinity_response_invalid', __( 'Infinity pagination did not return a cursor.', 'alynt-classmarker-bridge' ), false );
			}
		}
		if ( ! empty( $response['has_more'] ) ) {
			return $this->error( 'acmb_infinity_search_limit_exceeded', __( 'Infinity item lookup exceeded its safe pagination limit.', 'alynt-classmarker-bridge' ), false );
		}
		return $matches;
	}

	/** @param array<string, mixed> $item */
	private function item_email( array $item, string $attribute_id ): string {
		$values = isset( $item['values'] ) && is_array( $item['values'] ) ? $item['values'] : array();
		foreach ( $values as $value ) {
			if ( is_array( $value ) && (string) ( $value['attribute_id'] ?? '' ) === $attribute_id ) {
				return strtolower( sanitize_email( (string) ( $value['data'] ?? '' ) ) );
			}
		}
		return '';
	}

	/** @param array<string, mixed> $data @param array<string, string> $attributes @return array<int, array<string, mixed>> */
	private function values( array $data, array $attributes ): array {
		return array(
			array(
				'attribute_id' => $attributes['student_name'],
				'data'         => (string) $data['certificate_name'],
			),
			array(
				'attribute_id' => $attributes['student_email'],
				'data'         => (string) $data['email'],
			),
			array(
				'attribute_id' => $attributes['student_notes'],
				'data'         => __( 'Manual update needed', 'alynt-classmarker-bridge' ),
			),
			array(
				'attribute_id' => $attributes['score'],
				'data'         => (string) $data['percentage'],
			),
			array(
				'attribute_id' => $attributes['completed'],
				'data'         => wp_date( 'm/d/y', (int) $data['time_finished'], wp_timezone() ),
			),
			array(
				'attribute_id' => $attributes['got_digital_certificate'],
				// Infinity label attributes require an array of label IDs, even
				// when the field allows only one selection.
				'data'         => array( $attributes['got_digital_certificate_yes_label'] ),
			),
		);
	}

	/** @param array<int, array<string, mixed>> $values @param array<string, string> $attributes @return array<int, array<string, mixed>> */
	private function update_values( array $values, array $attributes ): array {
		$update_ids = array( $attributes['score'], $attributes['completed'], $attributes['got_digital_certificate'] );
		return array_values(
			array_filter(
				$values,
				static function ( array $value ) use ( $update_ids ): bool {
					return in_array( $value['attribute_id'], $update_ids, true );
				}
			)
		);
	}

	private function error( string $code, string $message, bool $retryable ): \WP_Error {
		return new \WP_Error( $code, $message, array( 'retryable' => $retryable ) );
	}

	/** @param array<mixed> $value */
	private function is_list( array $value ): bool {
		$i = 0;
		foreach ( array_keys( $value ) as $key ) {
			if ( $i !== $key ) {
				return false;
			}
			++$i;
		}
		return true;
	}
}
