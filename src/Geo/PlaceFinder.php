<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Coordinates;
use NestScore\Domain\NearbyPlace;
use NestScore\Http\HttpException;

defined( 'ABSPATH' ) || exit;

/**
 * Finds every relevant place around a point. Implementations: Overpass, a fake in tests.
 */
interface PlaceFinder {

	/**
	 * @return list<NearbyPlace> Places within $radius meters, walk_minutes still null.
	 * @throws HttpException When the remote service fails.
	 */
	public function find( Coordinates $center, int $radius ): array;
}
