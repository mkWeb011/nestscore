<?php

declare(strict_types=1);

namespace NestScore\Geo;

use DateTimeImmutable;
use NestScore\Domain\Amenity;
use NestScore\Domain\Coordinates;
use NestScore\Domain\LocationReport;
use NestScore\Domain\NearbyPlace;

defined( 'ABSPATH' ) || exit;

/**
 * Turns "everything Overpass found" into a compact report.
 *
 *  1. count every place per category (density),
 *  2. keep only the PER_CATEGORY closest places per category (straight line),
 *  3. ask WalkingTimes for all of them in ONE batch (one API call, not 30),
 *  4. re-sort each category by real walking time: across a river, the
 *     "closest" pharmacy can be the furthest walk.
 */
final class LocationReportBuilder {

	public const PER_CATEGORY = 3;

	public function __construct( private readonly WalkingTimes $walking ) {}

	/**
	 * @param list<NearbyPlace> $found
	 */
	public function build( Coordinates $origin, array $found, int $radius, DateTimeImmutable $now ): LocationReport {
		$counts  = Amenity::empty_counts();
		$grouped = array();

		foreach ( $found as $place ) {
			++$counts[ $place->amenity->value ];
			$grouped[ $place->amenity->value ][] = $place;
		}

		$picked = array();

		foreach ( $grouped as $amenity => $places ) {
			usort( $places, static fn ( NearbyPlace $a, NearbyPlace $b ): int => $a->distance <=> $b->distance );
			$picked[ $amenity ] = array_slice( $places, 0, self::PER_CATEGORY );
		}

		$flat   = array_merge( ...array_values( $picked ) );
		$result = $this->walking->minutes( $origin, array_map( static fn ( NearbyPlace $p ): Coordinates => $p->coordinates, $flat ) );
		$places = array();

		foreach ( $flat as $index => $place ) {
			$places[ $place->amenity->value ][] = $place->with_walk_minutes( $result->minutes[ $index ] ?? 0.0 );
		}

		foreach ( $places as $amenity => $list ) {
			usort( $list, static fn ( NearbyPlace $a, NearbyPlace $b ): int => $a->walk_minutes <=> $b->walk_minutes );
			$places[ $amenity ] = $list;
		}

		return new LocationReport( $radius, $now, $result->source, $counts, $places );
	}
}
