<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Coordinates;
use NestScore\Http\HttpClient;
use NestScore\Http\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * Geocoding with OpenStreetMap Nominatim (free, no API key).
 *
 * Usage policy we respect: max 1 request/second (RateLimiter), an identifying
 * User-Agent (set in WpHttpClient) and caching of results (CachedGeocoder).
 */
final class NominatimGeocoder implements Geocoder {

	public const ENDPOINT = 'https://nominatim.openstreetmap.org/search';

	public function __construct(
		private readonly HttpClient $http,
		private readonly RateLimiter $limiter,
		private readonly string $country_code = 'rs',
	) {}

	public function geocode( string $address ): ?Coordinates {
		$address = trim( $address );

		if ( '' === $address ) {
			return null;
		}

		$this->limiter->throttle( 'nominatim', 1100 );

		$results = $this->http->get_json(
			self::ENDPOINT,
			array(
				'q'            => $address,
				'format'       => 'jsonv2',
				'limit'        => 1,
				'countrycodes' => $this->country_code,
			)
		);

		$first = $results[0] ?? null;

		if ( ! is_array( $first ) ) {
			return null;
		}

		// Nominatim returns coordinates as strings ("44.8125449"), and "lon", not "lng".
		return Coordinates::try_from( $first['lat'] ?? null, $first['lon'] ?? null );
	}
}
