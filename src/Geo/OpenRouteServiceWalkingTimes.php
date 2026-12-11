<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Coordinates;
use NestScore\Http\HttpClient;
use NestScore\Http\HttpException;
use NestScore\Http\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * Real walking times along footpaths from openrouteservice.org (free key).
 *
 * ONE Matrix API request answers "origin -> every destination":
 *   POST /v2/matrix/foot-walking
 *   { "locations": [[lng,lat], ...], "sources": [0], "destinations": [1..n], "metrics": ["duration"] }
 * Response: { "durations": [[seconds, seconds, ...]] }. A null duration means
 * "no route" (e.g. a place on an island); that one destination falls back to
 * the straight-line estimate.
 *
 * Careful: GeoJSON order is [longitude, latitude], the opposite of how people say it.
 */
final class OpenRouteServiceWalkingTimes implements WalkingTimes {

	public const ENDPOINT = 'https://api.openrouteservice.org/v2/matrix/foot-walking';
	public const SOURCE   = 'openrouteservice';

	public function __construct(
		private readonly HttpClient $http,
		private readonly RateLimiter $limiter,
		private readonly string $api_key,
		private readonly StraightLineWalkingTimes $estimate = new StraightLineWalkingTimes(),
	) {}

	public function minutes( Coordinates $origin, array $destinations ): WalkingTimeResult {
		if ( array() === $destinations ) {
			return new WalkingTimeResult( array(), self::SOURCE );
		}

		if ( '' === $this->api_key ) {
			throw HttpException::transport( esc_url( self::ENDPOINT ), 'No openrouteservice API key configured.' );
		}

		$this->limiter->throttle( 'openrouteservice', 1600 ); // Stay well under the free plan's per-minute quota.

		$locations = array( array( $origin->lng, $origin->lat ) );

		foreach ( $destinations as $destination ) {
			$locations[] = array( $destination->lng, $destination->lat );
		}

		$data = $this->http->post_json(
			self::ENDPOINT,
			array(
				'locations'    => $locations,
				'sources'      => array( 0 ),
				'destinations' => range( 1, count( $destinations ) ),
				'metrics'      => array( 'duration' ),
			),
			array( 'Authorization' => $this->api_key )
		);

		$row = $data['durations'][0] ?? null;

		if ( ! is_array( $row ) || count( $row ) !== count( $destinations ) ) {
			throw HttpException::invalid_json( esc_url( self::ENDPOINT ) );
		}

		$fallback = $this->estimate->minutes( $origin, $destinations )->minutes;
		$minutes  = array();

		foreach ( array_values( $row ) as $index => $seconds ) {
			$minutes[] = is_numeric( $seconds ) ? round( (float) $seconds / 60, 1 ) : $fallback[ $index ];
		}

		return new WalkingTimeResult( $minutes, self::SOURCE );
	}
}
