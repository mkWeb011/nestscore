<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Coordinates;
use NestScore\Http\HttpException;
use NestScore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Decorator: try the routing service, and if it fails (quota, timeout, bad key)
 * use the offline estimate instead of failing the whole enrichment.
 *
 * Resilience rule: an optional, better data source must never make the core
 * feature worse than having no such source at all.
 */
final class FallbackWalkingTimes implements WalkingTimes {

	public function __construct(
		private readonly WalkingTimes $primary,
		private readonly WalkingTimes $fallback,
		private readonly Logger $logger,
	) {}

	public function minutes( Coordinates $origin, array $destinations ): WalkingTimeResult {
		try {
			return $this->primary->minutes( $origin, $destinations );
		} catch ( HttpException $error ) {
			$this->logger->warning( 'Routing service failed, using straight-line estimate', array( 'error' => $error->getMessage() ) );

			return $this->fallback->minutes( $origin, $destinations );
		}
	}
}
