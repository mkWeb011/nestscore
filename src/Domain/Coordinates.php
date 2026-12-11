<?php

declare(strict_types=1);

namespace NestScore\Domain;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Value Object: a valid point on Earth.
 *
 * If you hold a Coordinates object, it is valid. The constructor rejects
 * impossible values, so no other class needs to re-check them.
 */
final readonly class Coordinates {

	private const EARTH_RADIUS_METERS = 6_371_000;

	public function __construct(
		public float $lat,
		public float $lng,
	) {
		if ( $lat < -90.0 || $lat > 90.0 ) {
			throw new InvalidArgumentException( sprintf( 'Latitude %F is out of range [-90, 90].', (float) $lat ) );
		}

		if ( $lng < -180.0 || $lng > 180.0 ) {
			throw new InvalidArgumentException( sprintf( 'Longitude %F is out of range [-180, 180].', (float) $lng ) );
		}
	}

	/**
	 * Lenient factory for untrusted input (post meta, API responses): returns null instead of throwing.
	 */
	public static function try_from( mixed $lat, mixed $lng ): ?self {
		if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
			return null;
		}

		try {
			return new self( (float) $lat, (float) $lng );
		} catch ( InvalidArgumentException ) {
			return null;
		}
	}

	/**
	 * Great-circle distance in meters (haversine formula).
	 */
	public function distance_to( self $other ): float {
		$lat_from = deg2rad( $this->lat );
		$lat_to   = deg2rad( $other->lat );
		$d_lat    = $lat_to - $lat_from;
		$d_lng    = deg2rad( $other->lng - $this->lng );

		$a = sin( $d_lat / 2 ) ** 2 + cos( $lat_from ) * cos( $lat_to ) * sin( $d_lng / 2 ) ** 2;

		return 2 * self::EARTH_RADIUS_METERS * asin( min( 1.0, sqrt( $a ) ) );
	}

	public function equals( self $other ): bool {
		return abs( $this->lat - $other->lat ) < 1e-7 && abs( $this->lng - $other->lng ) < 1e-7;
	}
}
