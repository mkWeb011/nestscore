<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Cache\Cache;
use NestScore\Domain\Coordinates;

defined( 'ABSPATH' ) || exit;

/**
 * Decorator pattern: wraps ANY Geocoder and adds caching.
 *
 * Same interface in, same interface out. Neither NominatimGeocoder nor the code
 * that calls geocode() knows that caching exists. Want logging too? Write a
 * LoggingGeocoder and wrap again: new LoggingGeocoder(new CachedGeocoder(...)).
 */
final class CachedGeocoder implements Geocoder {

	private const MISS_TTL = 86400; // Retry unknown addresses after one day.

	public function __construct(
		private readonly Geocoder $inner,
		private readonly Cache $cache,
		private readonly int $ttl_seconds,
	) {}

	public function geocode( string $address ): ?Coordinates {
		$key    = 'geocode:' . mb_strtolower( trim( $address ) );
		$cached = $this->cache->get( $key );

		if ( is_array( $cached ) ) {
			return isset( $cached['lat'], $cached['lng'] ) ? Coordinates::try_from( $cached['lat'], $cached['lng'] ) : null;
		}

		$coordinates = $this->inner->geocode( $address );

		// Negative caching: remember "not found" too, so we don't hammer the API with a typo.
		if ( null === $coordinates ) {
			$this->cache->set( $key, array( 'miss' => true ), self::MISS_TTL );

			return null;
		}

		$this->cache->set(
			$key,
			array(
				'lat' => $coordinates->lat,
				'lng' => $coordinates->lng,
			),
			$this->ttl_seconds
		);

		return $coordinates;
	}
}
