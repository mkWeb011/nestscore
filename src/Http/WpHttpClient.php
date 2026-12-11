<?php

declare(strict_types=1);

namespace NestScore\Http;

use JsonException;

defined( 'ABSPATH' ) || exit;

/**
 * Adapter: our HttpClient interface implemented with the WordPress HTTP API.
 * wp_remote_request() picks the right transport (cURL/streams), honours proxies
 * and the 'http_request_args' filter, which raw cURL would ignore.
 */
final class WpHttpClient implements HttpClient {

	public function __construct(
		private readonly string $user_agent,
		private readonly int $timeout = 20,
	) {}

	public function get_json( string $url, array $query = array(), array $headers = array() ): array {
		$full_url = array() === $query ? $url : $url . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );

		return $this->request( 'GET', $full_url, $headers );
	}

	public function post_form_json( string $url, array $form, array $headers = array() ): array {
		return $this->request( 'POST', $url, $headers, $form );
	}

	public function post_json( string $url, array $payload, array $headers = array() ): array {
		return $this->request( 'POST', $url, $headers + array( 'Content-Type' => 'application/json' ), (string) wp_json_encode( $payload ) );
	}

	/**
	 * @param array<string, string>      $headers
	 * @param array<string, string>|string|null $body Form fields, or a raw (JSON) string.
	 * @return array<mixed>
	 */
	private function request( string $method, string $url, array $headers, array|string|null $body = null ): array {
		$args = array(
			'method'     => $method,
			'timeout'    => $this->timeout,
			'user-agent' => $this->user_agent,
			'headers'    => $headers + array( 'Accept' => 'application/json' ),
		);

		if ( null !== $body ) {
			$args['body'] = $body;
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			throw HttpException::transport( esc_url( $url ), esc_html( $response->get_error_message() ) );
		}

		$status = (int) wp_remote_retrieve_response_code( $response );

		if ( $status < 200 || $status >= 300 ) {
			throw HttpException::status( esc_url( $url ), (int) $status );
		}

		try {
			$decoded = json_decode( wp_remote_retrieve_body( $response ), true, 512, JSON_THROW_ON_ERROR );
		} catch ( JsonException ) {
			throw HttpException::invalid_json( esc_url( $url ) );
		}

		if ( ! is_array( $decoded ) ) {
			throw HttpException::invalid_json( esc_url( $url ) );
		}

		return $decoded;
	}
}
