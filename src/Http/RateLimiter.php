<?php

declare(strict_types=1);

namespace NestScore\Http;

use Closure;
use NestScore\Cache\Cache;
use NestScore\Support\Clock;

defined( 'ABSPATH' ) || exit;

/**
 * Guarantees a minimum interval between calls to the same external service.
 *
 * Nominatim's usage policy allows at most 1 request per second. We remember the
 * time of the last call per "bucket" and sleep for the remainder if needed.
 *
 * Limitation (deliberate trade-off): this is not atomic across parallel PHP
 * processes. Our calls run sequentially from WP-Cron, so that is acceptable.
 */
final class RateLimiter {

	/** @var Closure(int): void */
	private readonly Closure $sleeper;

	/**
	 * @param (Closure(int): void)|null $sleeper Receives milliseconds. Injected in tests to avoid real sleeping.
	 */
	public function __construct(
		private readonly Cache $cache,
		private readonly Clock $clock,
		?Closure $sleeper = null,
	) {
		$this->sleeper = $sleeper ?? static function ( int $milliseconds ): void {
			usleep( $milliseconds * 1000 );
		};
	}

	/**
	 * @return int Milliseconds waited.
	 */
	public function throttle( string $bucket, int $interval_ms ): int {
		$key    = 'ratelimit:' . $bucket;
		$now_ms = (int) $this->clock->now()->format( 'Uv' );
		$last   = $this->cache->get( $key );
		$wait   = is_int( $last ) ? max( 0, $last + $interval_ms - $now_ms ) : 0;

		if ( $wait > 0 ) {
			( $this->sleeper )( $wait );
		}

		$this->cache->set( $key, $now_ms + $wait, 60 );

		return $wait;
	}
}
