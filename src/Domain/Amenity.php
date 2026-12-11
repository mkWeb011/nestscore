<?php

declare(strict_types=1);

namespace NestScore\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The ten place categories that make up the location score.
 *
 * Everything that describes a category lives here: its default weight, the
 * walking time that earns full points, how many places count as "plenty",
 * how to find it in OpenStreetMap and how to recognise it in a result.
 * Adding a category means adding one case; no other class changes
 * (Open/Closed principle).
 */
enum Amenity: string {

	case School       = 'school';
	case Kindergarten = 'kindergarten';
	case Transit      = 'transit';
	case Supermarket  = 'supermarket';
	case Pharmacy     = 'pharmacy';
	case Healthcare   = 'healthcare';
	case Park         = 'park';
	case Playground   = 'playground';
	case Food         = 'food';
	case Fitness      = 'fitness';

	/** Weight in the balanced (default) profile. All weights sum to 100. */
	public function weight(): int {
		return match ( $this ) {
			self::School       => 14,
			self::Kindergarten => 8,
			self::Transit      => 16,
			self::Supermarket  => 14,
			self::Pharmacy     => 8,
			self::Healthcare   => 10,
			self::Park         => 10,
			self::Playground   => 5,
			self::Food         => 8,
			self::Fitness      => 7,
		};
	}

	/** Walking minutes that still earn full proximity points. */
	public function ideal_minutes(): int {
		return match ( $this ) {
			self::Transit                                    => 4,
			self::Kindergarten, self::Supermarket, self::Playground, self::Food => 6,
			self::School, self::Pharmacy, self::Park         => 8,
			self::Healthcare, self::Fitness                  => 12,
		};
	}

	/** How many places give full density points. More than this adds nothing. */
	public function saturation(): int {
		return match ( $this ) {
			self::Transit     => 4,
			self::Supermarket => 3,
			self::Food        => 6,
			default           => 2,
		};
	}

	public function label(): string {
		return match ( $this ) {
			self::School       => __( 'Schools', 'nestscore' ),
			self::Kindergarten => __( 'Kindergartens', 'nestscore' ),
			self::Transit      => __( 'Public transport', 'nestscore' ),
			self::Supermarket  => __( 'Shops', 'nestscore' ),
			self::Pharmacy     => __( 'Pharmacies', 'nestscore' ),
			self::Healthcare   => __( 'Doctors & clinics', 'nestscore' ),
			self::Park         => __( 'Parks', 'nestscore' ),
			self::Playground   => __( 'Playgrounds', 'nestscore' ),
			self::Food         => __( 'Cafés & restaurants', 'nestscore' ),
			self::Fitness      => __( 'Gyms & sports', 'nestscore' ),
		};
	}

	/** Untranslated label for AI prompts (the prompt language is controlled separately). */
	public function prompt_label(): string {
		return match ( $this ) {
			self::School       => 'school',
			self::Kindergarten => 'kindergarten',
			self::Transit      => 'public transport stop',
			self::Supermarket  => 'supermarket',
			self::Pharmacy     => 'pharmacy',
			self::Healthcare   => 'doctor or clinic',
			self::Park         => 'park',
			self::Playground   => 'playground',
			self::Food         => 'café or restaurant',
			self::Fitness      => 'gym or sports centre',
		};
	}

	/** Marker colour on the map. Colour-blind safe palette, each paired with a letter. */
	public function color(): string {
		return match ( $this ) {
			self::School       => '#2563eb',
			self::Kindergarten => '#7c3aed',
			self::Transit      => '#0891b2',
			self::Supermarket  => '#ea580c',
			self::Pharmacy     => '#16a34a',
			self::Healthcare   => '#dc2626',
			self::Park         => '#15803d',
			self::Playground   => '#ca8a04',
			self::Food         => '#db2777',
			self::Fitness      => '#475569',
		};
	}

	/** One-letter symbol drawn inside the marker, so colour is never the only signal. */
	public function symbol(): string {
		return match ( $this ) {
			self::School       => 'S',
			self::Kindergarten => 'K',
			self::Transit      => 'T',
			self::Supermarket  => 'M',
			self::Pharmacy     => 'A',
			self::Healthcare   => 'D',
			self::Park         => 'P',
			self::Playground   => 'I',
			self::Food         => 'C',
			self::Fitness      => 'F',
		};
	}

	/**
	 * Overpass QL tag filters for this category.
	 *
	 * @return list<string>
	 */
	public function overpass_selectors(): array {
		return match ( $this ) {
			self::School       => array( '["amenity"="school"]' ),
			self::Kindergarten => array( '["amenity"~"^(kindergarten|childcare)$"]' ),
			self::Transit      => array( '["highway"="bus_stop"]', '["railway"~"^(tram_stop|station|halt)$"]' ),
			self::Supermarket  => array( '["shop"~"^(supermarket|convenience|greengrocer)$"]' ),
			self::Pharmacy     => array( '["amenity"="pharmacy"]' ),
			self::Healthcare   => array( '["amenity"~"^(doctors|clinic|hospital|dentist)$"]' ),
			self::Park         => array( '["leisure"="park"]' ),
			self::Playground   => array( '["leisure"="playground"]' ),
			self::Food         => array( '["amenity"~"^(restaurant|cafe|fast_food)$"]' ),
			self::Fitness      => array( '["leisure"~"^(fitness_centre|sports_centre)$"]' ),
		};
	}

	/**
	 * @param array<string, mixed> $tags OSM tags of one element.
	 */
	public function matches( array $tags ): bool {
		$amenity = $tags['amenity'] ?? null;
		$leisure = $tags['leisure'] ?? null;

		return match ( $this ) {
			self::School       => 'school' === $amenity,
			self::Kindergarten => in_array( $amenity, array( 'kindergarten', 'childcare' ), true ),
			self::Transit      => 'bus_stop' === ( $tags['highway'] ?? null ) || in_array( $tags['railway'] ?? null, array( 'tram_stop', 'station', 'halt' ), true ),
			self::Supermarket  => in_array( $tags['shop'] ?? null, array( 'supermarket', 'convenience', 'greengrocer' ), true ),
			self::Pharmacy     => 'pharmacy' === $amenity,
			self::Healthcare   => in_array( $amenity, array( 'doctors', 'clinic', 'hospital', 'dentist' ), true ),
			self::Park         => 'park' === $leisure,
			self::Playground   => 'playground' === $leisure,
			self::Food         => in_array( $amenity, array( 'restaurant', 'cafe', 'fast_food' ), true ),
			self::Fitness      => in_array( $leisure, array( 'fitness_centre', 'sports_centre' ), true ),
		};
	}

	/**
	 * @param array<string, mixed> $tags
	 */
	public static function from_tags( array $tags ): ?self {
		foreach ( self::cases() as $case ) {
			if ( $case->matches( $tags ) ) {
				return $case;
			}
		}

		return null;
	}

	/** @return array<string, int> Every category with a count of 0. */
	public static function empty_counts(): array {
		return array_fill_keys( array_column( self::cases(), 'value' ), 0 );
	}

	/** @return array<string, array{label: string, color: string, symbol: string}> For JavaScript (map legend). */
	public static function legend(): array {
		$legend = array();

		foreach ( self::cases() as $case ) {
			$legend[ $case->value ] = array(
				'label'  => $case->label(),
				'color'  => $case->color(),
				'symbol' => $case->symbol(),
			);
		}

		return $legend;
	}
}
