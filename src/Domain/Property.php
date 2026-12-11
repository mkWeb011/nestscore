<?php

declare(strict_types=1);

namespace NestScore\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The core domain object: one listing, already validated and typed.
 *
 * It knows nothing about WP_Post or post meta. The repository translates
 * WordPress storage into this object, so the rest of the code never touches
 * get_post_meta() and could be reused in Laravel unchanged.
 */
final readonly class Property {

	/**
	 * @param list<string>          $features     Term names, e.g. "Parking", "Elevator".
	 * @param array<string, string> $descriptions Language code => AI-written description.
	 */
	public function __construct(
		public int $id,
		public string $title,
		public string $url,
		public string $status,
		public PropertyType $type,
		public ListingPurpose $purpose,
		public ?int $price = null,
		public ?float $area = null,
		public ?float $rooms = null,
		public ?int $floor = null,
		public string $address = '',
		public string $city = '',
		public ?Coordinates $coordinates = null,
		public ?LocationReport $location = null,
		public array $features = array(),
		public ?string $image_url = null,
		public array $descriptions = array(),
		public bool $coordinates_locked = false,
	) {}

	public function price_per_square_meter(): ?float {
		if ( null === $this->price || null === $this->area || $this->area <= 0.0 ) {
			return null;
		}

		return round( $this->price / $this->area, 2 );
	}

	public function full_address(): string {
		return implode( ', ', array_filter( array( trim( $this->address ), trim( $this->city ) ) ) );
	}

	/**
	 * True when the map position is owned by someone else (a theme, an import)
	 * and must never be overwritten by geocoding the address.
	 */
	public function must_keep_coordinates(): bool {
		return $this->coordinates_locked && null !== $this->coordinates;
	}

	public function has_location(): bool {
		return null !== $this->coordinates;
	}

	public function is_published(): bool {
		return 'publish' === $this->status;
	}

	public function description( Language $language ): ?string {
		$text = $this->descriptions[ $language->value ] ?? '';

		return '' === $text ? null : $text;
	}
}
