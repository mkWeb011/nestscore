<?php

declare(strict_types=1);

namespace NestScore\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Key/value cache abstraction. Production: transients. Tests: an in-memory array.
 * Laravel equivalent: Illuminate\Contracts\Cache\Repository.
 */
interface Cache {

	/** Returns null on a miss. */
	public function get( string $key ): mixed;

	public function set( string $key, mixed $value, int $ttl_seconds ): void;

	public function delete( string $key ): void;

	/**
	 * Return the cached value, or compute it with $callback, store it and return it.
	 *
	 * @template T
	 * @param callable(): T $callback
	 * @return T
	 */
	public function remember( string $key, int $ttl_seconds, callable $callback ): mixed;
}
