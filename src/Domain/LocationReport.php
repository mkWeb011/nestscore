<?php

declare(strict_types=1);

namespace NestScore\Domain;

use DateTimeImmutable;
use Exception;

defined( 'ABSPATH' ) || exit;

/**
 * Value Object: the FACTS about a listing's surroundings.
 *
 * It stores what was found (how many places per category, the nearest few with
 * walking times), never a score. Scores are derived from these facts by
 * LocationScorer with a ScoreProfile, at render time. That way a new profile
 * ("Student", "Family") needs no new API calls: same facts, different weights.
 */
final readonly class LocationReport {

	public const SOURCE_ESTIMATE = 'estimate';

	/**
	 * @param array<string, int>               $counts Amenity value => places found within the radius.
	 * @param array<string, list<NearbyPlace>> $places Amenity value => nearest places, closest first.
	 */
	public function __construct(
		public int $radius,
		public DateTimeImmutable $calculated_at,
		public string $walk_source = self::SOURCE_ESTIMATE,
		public array $counts = array(),
		public array $places = array(),
	) {}

	public function count_for( Amenity $amenity ): int {
		return $this->counts[ $amenity->value ] ?? 0;
	}

	/** @return list<NearbyPlace> */
	public function places_for( Amenity $amenity ): array {
		return $this->places[ $amenity->value ] ?? array();
	}

	public function nearest( Amenity $amenity ): ?NearbyPlace {
		return $this->places_for( $amenity )[0] ?? null;
	}

	/** @return list<NearbyPlace> Every stored place, for the map. */
	public function all_places(): array {
		return array_values( array_merge( ...array_values( $this->places ) ) );
	}

	/** True when walking times are straight-line estimates, not real routes. */
	public function is_estimated(): bool {
		return self::SOURCE_ESTIMATE === $this->walk_source;
	}

	public function is_stale( DateTimeImmutable $now, int $max_age_days ): bool {
		return $this->calculated_at->modify( sprintf( '+%d days', $max_age_days ) ) < $now;
	}

	/**
	 * @return array{radius: int, calculated_at: string, walk_source: string, counts: array<string, int>, places: array<string, list<array<string, mixed>>>}
	 */
	public function to_array(): array {
		$places = array();

		foreach ( $this->places as $amenity => $list ) {
			$places[ $amenity ] = array_map( static fn ( NearbyPlace $place ): array => $place->to_array(), $list );
		}

		return array(
			'radius'        => $this->radius,
			'calculated_at' => $this->calculated_at->format( DATE_ATOM ),
			'walk_source'   => $this->walk_source,
			'counts'        => $this->counts,
			'places'        => $places,
		);
	}

	/**
	 * @param array<mixed> $data
	 */
	public static function from_array( array $data ): ?self {
		if ( ! isset( $data['calculated_at'] ) || ! is_array( $data['counts'] ?? null ) ) {
			return null;
		}

		$counts = Amenity::empty_counts();
		$places = array();

		foreach ( Amenity::cases() as $amenity ) {
			$counts[ $amenity->value ] = max( 0, (int) ( $data['counts'][ $amenity->value ] ?? 0 ) );
			$rows                      = $data['places'][ $amenity->value ] ?? array();
			$list                      = array();

			foreach ( is_array( $rows ) ? $rows : array() as $row ) {
				$place = is_array( $row ) ? NearbyPlace::from_array( $row ) : null;

				if ( null !== $place && $place->amenity === $amenity ) {
					$list[] = $place;
				}
			}

			if ( array() !== $list ) {
				$places[ $amenity->value ] = $list;
			}
		}

		try {
			$calculated_at = new DateTimeImmutable( (string) $data['calculated_at'] );
		} catch ( Exception ) {
			return null;
		}

		return new self(
			max( 0, (int) ( $data['radius'] ?? 0 ) ),
			$calculated_at,
			is_string( $data['walk_source'] ?? null ) ? $data['walk_source'] : self::SOURCE_ESTIMATE,
			$counts,
			$places,
		);
	}
}
