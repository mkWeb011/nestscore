<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Coordinates;
use NestScore\Http\HttpException;

defined( 'ABSPATH' ) || exit;

/**
 * Address -> coordinates. Implementations: Nominatim, a cache decorator, a fake in tests.
 */
interface Geocoder {

	/**
	 * @return Coordinates|null Null when the address was not found.
	 * @throws HttpException When the remote service fails.
	 */
	public function geocode( string $address ): ?Coordinates;
}
