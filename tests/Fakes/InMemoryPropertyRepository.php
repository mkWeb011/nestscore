<?php

declare(strict_types=1);

namespace NestScore\Tests\Fakes;

use NestScore\Domain\Coordinates;
use NestScore\Domain\Language;
use NestScore\Domain\LocationReport;
use NestScore\Domain\Property;
use NestScore\Domain\PropertyQuery;
use NestScore\Domain\PropertyRepository;
use NestScore\Domain\PropertySearchResult;

/**
 * PropertyRepository backed by a PHP array.
 * This class is the proof that the interface was worth it: services work
 * identically with it, and tests need no database.
 */
final class InMemoryPropertyRepository implements PropertyRepository {

	/** @var array<int, Property> */
	private array $items = array();

	/** @var array<int, string> */
	private array $geocoded = array();

	/** @var array<int, array<string, string>> */
	public array $descriptions = array();

	public function add( Property $property ): self {
		$this->items[ $property->id ] = $property;

		return $this;
	}

	public function find( int $id ): ?Property {
		return $this->items[ $id ] ?? null;
	}

	public function search( PropertyQuery $query ): PropertySearchResult {
		$matches = array_values(
			array_filter(
				$this->items,
				static fn ( Property $p ): bool => $p->is_published()
					&& ( null === $query->type || $p->type === $query->type )
					&& ( null === $query->purpose || $p->purpose === $query->purpose )
					&& ( null === $query->city || strtolower( $p->city ) === $query->city )
					&& ( null === $query->min_price || ( $p->price ?? 0 ) >= $query->min_price )
					&& ( null === $query->max_price || ( $p->price ?? PHP_INT_MAX ) <= $query->max_price )
					&& ( null === $query->min_rooms || ( $p->rooms ?? 0 ) >= $query->min_rooms )
			)
		);

		return new PropertySearchResult(
			array_slice( $matches, $query->offset(), $query->per_page ),
			count( $matches ),
			$query
		);
	}

	public function all(): iterable {
		foreach ( $this->items as $item ) {
			if ( $item->is_published() ) {
				yield $item;
			}
		}
	}

	public function with_location( int $limit ): array {
		return array_slice( array_values( array_filter( $this->items, static fn ( Property $p ): bool => $p->has_location() ) ), 0, $limit );
	}

	public function ids_needing_enrichment( int $limit, int $max_age_days ): array {
		return array_slice( array_keys( array_filter( $this->items, static fn ( Property $p ): bool => null === $p->location ) ), 0, $limit );
	}

	public function cities(): array {
		$cities = array();

		foreach ( $this->items as $item ) {
			if ( '' !== $item->city ) {
				$cities[ strtolower( $item->city ) ] = $item->city;
			}
		}

		return $cities;
	}

	public function geocoded_address( int $id ): ?string {
		return $this->geocoded[ $id ] ?? null;
	}

	public function save_coordinates( int $id, Coordinates $coordinates, string $geocoded_address ): void {
		$this->geocoded[ $id ] = $geocoded_address;
		$this->replace( $id, array( 'coordinates' => $coordinates ) );
	}

	public function save_location( int $id, LocationReport $report ): void {
		$this->replace( $id, array( 'location' => $report ) );
	}

	public function save_description( int $id, Language $language, string $text ): void {
		$this->descriptions[ $id ][ $language->value ] = $text;
	}

	/**
	 * Property is immutable, so "update" means building a new object.
	 *
	 * @param array<string, mixed> $changes
	 */
	private function replace( int $id, array $changes ): void {
		$old = $this->items[ $id ];

		$this->items[ $id ] = new Property(
			id: $old->id,
			title: $old->title,
			url: $old->url,
			status: $old->status,
			type: $old->type,
			purpose: $old->purpose,
			price: $old->price,
			area: $old->area,
			rooms: $old->rooms,
			floor: $old->floor,
			address: $old->address,
			city: $old->city,
			coordinates: $changes['coordinates'] ?? $old->coordinates,
			location: $changes['location'] ?? $old->location,
			features: $old->features,
			image_url: $old->image_url,
			descriptions: $old->descriptions,
			coordinates_locked: $old->coordinates_locked,
		);
	}
}
