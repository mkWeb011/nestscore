<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Coordinates;
use NestScore\Domain\LocationReport;

defined( 'ABSPATH' ) || exit;

/**
 * Offline estimate: straight-line distance x a detour factor, at walking speed.
 *
 * Streets are never straight; in European cities real walking routes are on
 * average 20-40% longer than the straight line, so 1.3 is a fair middle. The
 * result is always labelled "estimated" on the page.
 */
final class StraightLineWalkingTimes implements WalkingTimes {

	public const DETOUR_FACTOR    = 1.3;
	public const METERS_PER_MINUTE = 80.0; // 4.8 km/h.

	public function minutes( Coordinates $origin, array $destinations ): WalkingTimeResult {
		$minutes = array_map(
			static fn ( Coordinates $to ): float => round( $origin->distance_to( $to ) * self::DETOUR_FACTOR / self::METERS_PER_MINUTE, 1 ),
			$destinations
		);

		return new WalkingTimeResult( array_values( $minutes ), LocationReport::SOURCE_ESTIMATE );
	}
}
