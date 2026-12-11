<?php

declare(strict_types=1);

namespace NestScore\Tests\Fakes;

use NestScore\Cache\Cache;

/**
 * In-memory Cache. Same contract as TransientCache, no database.
 */
final class ArrayCache implements Cache {

	/** @var array<string, mixed> */
	public array $items = array();

	/** @var array<string, int> */
	public array $ttls = array();

	public function get( string $key ): mixed {
		return $this->items[ $key ] ?? null;
	}

	public function set( string $key, mixed $value, int $ttl_seconds ): void {
		$this->items[ $key ] = $value;
		$this->ttls[ $key ]  = $ttl_seconds;
	}

	public function delete( string $key ): void {
		unset( $this->items[ $key ], $this->ttls[ $key ] );
	}

	public function remember( string $key, int $ttl_seconds, callable $callback ): mixed {
		$cached = $this->get( $key );

		if ( null !== $cached ) {
			return $cached;
		}

		$value = $callback();
		$this->set( $key, $value, $ttl_seconds );

		return $value;
	}
}
