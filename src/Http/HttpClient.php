<?php

declare(strict_types=1);

namespace NestScore\Http;

defined( 'ABSPATH' ) || exit;

/**
 * Port for outgoing HTTP calls that return JSON.
 * Domain services depend on this interface, never on wp_remote_get() directly.
 */
interface HttpClient {

	/**
	 * @param array<string, scalar> $query
	 * @param array<string, string> $headers
	 * @return array<mixed>
	 *
	 * @throws HttpException On network errors, non-2xx status or invalid JSON.
	 */
	public function get_json( string $url, array $query = array(), array $headers = array() ): array;

	/**
	 * @param array<string, string> $form    Sent as application/x-www-form-urlencoded.
	 * @param array<string, string> $headers
	 * @return array<mixed>
	 *
	 * @throws HttpException On network errors, non-2xx status or invalid JSON.
	 */
	public function post_form_json( string $url, array $form, array $headers = array() ): array;

	/**
	 * @param array<mixed>          $payload Encoded as a JSON body (Content-Type: application/json).
	 * @param array<string, string> $headers
	 * @return array<mixed>
	 *
	 * @throws HttpException On network errors, non-2xx status or invalid JSON.
	 */
	public function post_json( string $url, array $payload, array $headers = array() ): array;
}
