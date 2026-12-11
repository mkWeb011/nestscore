<?php

declare(strict_types=1);

namespace NestScore\Tests\Fakes;

use DateTimeImmutable;
use NestScore\Domain\Amenity;
use NestScore\Domain\Coordinates;
use NestScore\Domain\LocationReport;
use NestScore\Domain\NearbyPlace;

/**
 * Builds a LocationReport from "category => walking minutes" in one line:
 *   ReportFactory::make( array( 'school' => 5, 'transit' => 3 ) )
 */
final class ReportFactory {

	/**
	 * @param array<string, float|int> $minutes Amenity value => walk minutes of the nearest place.
	 * @param array<string, int>       $counts  Amenity value => count (default 1 for every place given).
	 */
	public static function make( array $minutes, array $counts = array(), string $source = LocationReport::SOURCE_ESTIMATE ): LocationReport {
		$places     = array();
		$all_counts = Amenity::empty_counts();

		foreach ( $minutes as $amenity => $walk ) {
			$places[ $amenity ]     = array(
				new NearbyPlace( Amenity::from( $amenity ), ucfirst( $amenity ) . ' 1', new Coordinates( 44.81, 20.46 ), (int) ( $walk * 70 ), (float) $walk ),
			);
			$all_counts[ $amenity ] = $counts[ $amenity ] ?? 1;
		}

		return new LocationReport( 800, new DateTimeImmutable( '2026-11-01T10:00:00+00:00' ), $source, $all_counts, $places );
	}
}
