<?php

declare(strict_types=1);

namespace NestScore\Tests\Fakes;

use NestScore\Http\HttpClient;
use NestScore\Http\HttpException;

/**
 * Records every request and returns queued responses. No network in unit tests.
 */
final class FakeHttpClient implements HttpClient {

	/** @var list<array{method: string, url: string, query: array<mixed>, form: array<mixed>}> */
	public array $requests = array();

	/** @var list<array<mixed>|HttpException> */
	private array $responses = array();

	/**
	 * @param array<mixed>|HttpException $response
	 */
	public function queue( array|HttpException $response ): self {
		$this->responses[] = $response;

		return $this;
	}

	public function get_json( string $url, array $query = array(), array $headers = array() ): array {
		$this->requests[] = array(
			'method' => 'GET',
			'url'    => $url,
			'query'  => $query,
			'form'   => array(),
		);

		return $this->next();
	}

	public function post_form_json( string $url, array $form, array $headers = array() ): array {
		$this->requests[] = array(
			'method' => 'POST',
			'url'    => $url,
			'query'  => array(),
			'form'   => $form,
		);

		return $this->next();
	}

	public function post_json( string $url, array $payload, array $headers = array() ): array {
		$this->requests[] = array(
			'method'  => 'POST',
			'url'     => $url,
			'query'   => array(),
			'form'    => $payload,
			'headers' => $headers,
		);

		return $this->next();
	}

	/**
	 * @return array<mixed>
	 */
	private function next(): array {
		$response = array_shift( $this->responses ) ?? array();

		if ( $response instanceof HttpException ) {
			throw $response;
		}

		return $response;
	}
}
