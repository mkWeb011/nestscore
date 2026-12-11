<?php

declare(strict_types=1);

namespace NestScore\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Cache backed by the WordPress Transients API.
 *
 * - Keys are hashed: transient names have a length limit (172 chars).
 * - Values are wrapped in ['v' => ...] because get_transient() returns false on a miss,
 *   so a legitimately cached false would be indistinguishable from "not cached".
 * - With a persistent object cache (Redis/Memcached) transients live in memory automatically.
 */
final class TransientCache implements Cache {

	public function __construct( private readonly string $prefix = 'nestscore_' ) {}

	public function get( string $key ): mixed {
		$stored = get_transient( $this->name( $key ) );

		return is_array( $stored ) && array_key_exists( 'v', $stored ) ? $stored['v'] : null;
	}

	public function set( string $key, mixed $value, int $ttl_seconds ): void {
		set_transient( $this->name( $key ), array( 'v' => $value ), max( 1, $ttl_seconds ) );
	}

	public function delete( string $key ): void {
		delete_transient( $this->name( $key ) );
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

	private function name( string $key ): string {
		return $this->prefix . md5( $key );
	}
}
