<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Amenity;
use NestScore\Domain\LocationReport;
use NestScore\Domain\LocationScore;
use NestScore\Domain\ScoreProfile;

defined( 'ABSPATH' ) || exit;

/**
 * Facts + profile => score. A pure function: same input, same output, no I/O.
 *
 * Per category (0-100):
 *   proximity = 1 when the nearest place is within the ideal walk,
 *               falling linearly to 0 at ideal + FADE_MINUTES
 *   density   = min(count, saturation) / saturation
 *   category  = 100 * (0.75 * proximity + 0.25 * density)
 *
 * Total = weighted average of the categories with the profile's weights.
 * Proximity dominates on purpose: "a school 5 minutes away" matters more to a
 * buyer than "three schools somewhere within 800 m".
 */
final class LocationScorer {

	public const FADE_MINUTES = 15;

	private const PROXIMITY_SHARE = 0.75;

	public function score( LocationReport $report, ScoreProfile $profile ): LocationScore {
		$categories = array();
		$weighted   = 0.0;

		foreach ( Amenity::cases() as $amenity ) {
			$value                          = $this->category( $report, $amenity );
			$categories[ $amenity->value ] = $value;
			$weighted                      += $value * $profile->weight_for( $amenity );
		}

		return new LocationScore( $profile, (int) round( $weighted / $profile->total_weight() ), $categories );
	}

	public function category( LocationReport $report, Amenity $amenity ): int {
		$nearest = $report->nearest( $amenity );

		if ( null === $nearest ) {
			return 0;
		}

		$density = min( $report->count_for( $amenity ), $amenity->saturation() ) / $amenity->saturation();

		return (int) round( 100 * ( self::PROXIMITY_SHARE * $this->proximity( $nearest->walk_minutes, $amenity ) + ( 1 - self::PROXIMITY_SHARE ) * $density ) );
	}

	public function proximity( ?float $minutes, Amenity $amenity ): float {
		if ( null === $minutes ) {
			return 0.0;
		}

		$over_ideal = $minutes - $amenity->ideal_minutes();

		if ( $over_ideal <= 0 ) {
			return 1.0;
		}

		return max( 0.0, 1 - $over_ideal / self::FADE_MINUTES );
	}
}
