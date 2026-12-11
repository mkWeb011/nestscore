<?php

declare(strict_types=1);

namespace NestScore\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Search criteria as an immutable object.
 *
 * REST requests, the search block and WP-CLI all build a PropertyQuery,
 * so filtering rules exist exactly once (DRY).
 */
final readonly class PropertyQuery {

	public const DEFAULT_PER_PAGE = 12;
	public const MAX_PER_PAGE     = 50;

	public int $page;
	public int $per_page;

	public function __construct(
		public ?string $city = null,
		public ?PropertyType $type = null,
		public ?ListingPurpose $purpose = null,
		public ?int $min_price = null,
		public ?int $max_price = null,
		public ?float $min_rooms = null,
		int $page = 1,
		int $per_page = self::DEFAULT_PER_PAGE,
	) {
		$this->page     = max( 1, $page );
		$this->per_page = max( 1, min( self::MAX_PER_PAGE, $per_page ) );
	}

	/**
	 * Builds a query from untrusted input (REST params, $_GET).
	 *
	 * @param array<mixed> $input
	 * @param string       $prefix Key prefix, e.g. "nestscore_" for front-end forms ("type" and
	 *                             "page" would collide with WordPress' own query vars).
	 */
	public static function from_array( array $input, string $prefix = '' ): self {
		$get = static fn ( string $key ): mixed => $input[ $prefix . $key ] ?? null;

		$city = is_string( $get( 'city' ) ) ? strtolower( trim( $get( 'city' ) ) ) : '';
		$city = 1 === preg_match( '/^[a-z0-9-]+$/', $city ) ? $city : null;

		$min_price = self::positive_int( $get( 'min_price' ) );
		$max_price = self::positive_int( $get( 'max_price' ) );

		if ( null !== $min_price && null !== $max_price && $min_price > $max_price ) {
			[ $min_price, $max_price ] = array( $max_price, $min_price );
		}

		$min_rooms = is_numeric( $get( 'min_rooms' ) ) && (float) $get( 'min_rooms' ) > 0 ? (float) $get( 'min_rooms' ) : null;

		return new self(
			city: $city,
			type: is_string( $get( 'type' ) ) ? PropertyType::tryFrom( $get( 'type' ) ) : null,
			purpose: is_string( $get( 'purpose' ) ) ? ListingPurpose::tryFrom( $get( 'purpose' ) ) : null,
			min_price: $min_price,
			max_price: $max_price,
			min_rooms: $min_rooms,
			page: self::positive_int( $get( 'page' ) ) ?? 1,
			per_page: self::positive_int( $get( 'per_page' ) ) ?? self::DEFAULT_PER_PAGE,
		);
	}

	public function offset(): int {
		return ( $this->page - 1 ) * $this->per_page;
	}

	/**
	 * Only the filters that are set. Used for URLs and cache keys.
	 *
	 * @return array<string, string|int|float>
	 */
	public function filters(): array {
		return array_filter(
			array(
				'city'      => $this->city,
				'type'      => $this->type?->value,
				'purpose'   => $this->purpose?->value,
				'min_price' => $this->min_price,
				'max_price' => $this->max_price,
				'min_rooms' => $this->min_rooms,
			),
			static fn ( mixed $value ): bool => null !== $value
		);
	}

	private static function positive_int( mixed $value ): ?int {
		return is_numeric( $value ) && (int) $value > 0 ? (int) $value : null;
	}
}
