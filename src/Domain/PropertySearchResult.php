<?php

declare(strict_types=1);

namespace NestScore\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * One page of results plus the total, for pagination.
 */
final readonly class PropertySearchResult {

	/**
	 * @param list<Property> $items
	 */
	public function __construct(
		public array $items,
		public int $total,
		public PropertyQuery $query,
	) {}

	public function total_pages(): int {
		return 0 === $this->total ? 0 : (int) ceil( $this->total / $this->query->per_page );
	}

	public function is_empty(): bool {
		return array() === $this->items;
	}
}
