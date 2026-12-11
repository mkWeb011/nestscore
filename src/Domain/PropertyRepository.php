<?php

declare(strict_types=1);

namespace NestScore\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Repository pattern: the domain asks for properties in domain terms;
 * HOW they are stored (posts + post meta) is an infrastructure detail.
 *
 * Laravel comparison: this is the role Eloquent models play, but behind an
 * interface, so tests can use an in-memory implementation.
 */
interface PropertyRepository {

	public function find( int $id ): ?Property;

	public function search( PropertyQuery $query ): PropertySearchResult;

	/**
	 * Iterates every published property in batches (generator: constant memory).
	 *
	 * @return iterable<Property>
	 */
	public function all(): iterable;

	/**
	 * @return list<Property> Published properties that have coordinates.
	 */
	public function with_location( int $limit ): array;

	/**
	 * @return list<int> IDs without location data, or with data older than $max_age_days.
	 */
	public function ids_needing_enrichment( int $limit, int $max_age_days ): array;

	/**
	 * @return array<string, string> City slug => city name.
	 */
	public function cities(): array;

	/** The address string that produced the stored coordinates (to detect address changes). */
	public function geocoded_address( int $id ): ?string;

	public function save_coordinates( int $id, Coordinates $coordinates, string $geocoded_address ): void;

	public function save_location( int $id, LocationReport $report ): void;

	public function save_description( int $id, Language $language, string $text ): void;
}
