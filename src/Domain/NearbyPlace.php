<?php

declare(strict_types=1);

namespace NestScore\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Value Object: one real place near a listing ("OŠ Vuk Karadžić, 420 m, 6 min walk").
 *
 * walk_minutes is null until a WalkingTimes service has filled it in. The
 * object is immutable: with_walk_minutes() returns a copy.
 */
final readonly class NearbyPlace {

	public function __construct(
		public Amenity $amenity,
		public string $name,
		public Coordinates $coordinates,
		public int $distance,
		public ?float $walk_minutes = null,
	) {}

	public function with_walk_minutes( float $minutes ): self {
		return new self( $this->amenity, $this->name, $this->coordinates, $this->distance, round( max( 0.0, $minutes ), 1 ) );
	}

	/** Display name: OSM places without a name get their category label ("Pharmacy"). */
	public function display_name(): string {
		return '' !== $this->name ? $this->name : $this->amenity->prompt_label();
	}

	/** Whole minutes for people: 0.4 min is "1 min", never "0 min". */
	public function rounded_minutes(): ?int {
		return null === $this->walk_minutes ? null : max( 1, (int) round( $this->walk_minutes ) );
	}

	/**
	 * @return array{amenity: string, name: string, lat: float, lng: float, distance: int, walk_minutes: float|null}
	 */
	public function to_array(): array {
		return array(
			'amenity'      => $this->amenity->value,
			'name'         => $this->name,
			'lat'          => $this->coordinates->lat,
			'lng'          => $this->coordinates->lng,
			'distance'     => $this->distance,
			'walk_minutes' => $this->walk_minutes,
		);
	}

	/**
	 * Lenient: stored JSON may be old or edited by hand, so bad rows return null instead of throwing.
	 *
	 * @param array<mixed> $data
	 */
	public static function from_array( array $data ): ?self {
		$amenity     = Amenity::tryFrom( (string) ( $data['amenity'] ?? '' ) );
		$coordinates = Coordinates::try_from( $data['lat'] ?? null, $data['lng'] ?? null );

		if ( null === $amenity || null === $coordinates ) {
			return null;
		}

		$minutes = $data['walk_minutes'] ?? null;

		return new self(
			$amenity,
			is_string( $data['name'] ?? null ) ? $data['name'] : '',
			$coordinates,
			max( 0, (int) ( $data['distance'] ?? 0 ) ),
			is_numeric( $minutes ) ? (float) $minutes : null,
		);
	}
}
