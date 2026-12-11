<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Coordinates;
use NestScore\Http\HttpException;

defined( 'ABSPATH' ) || exit;

/**
 * Walking minutes from one origin to many destinations, in one call.
 *
 * Implementations: StraightLineWalkingTimes (offline estimate),
 * OpenRouteServiceWalkingTimes (real footpaths), FallbackWalkingTimes (decorator).
 */
interface WalkingTimes {

	/**
	 * @param list<Coordinates> $destinations
	 * @throws HttpException When a remote service fails.
	 */
	public function minutes( Coordinates $origin, array $destinations ): WalkingTimeResult;
}
