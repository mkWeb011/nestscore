<?php

declare(strict_types=1);

namespace NestScore\WordPress;

use NestScore\Domain\Coordinates;
use NestScore\Domain\Language;
use NestScore\Domain\ListingPurpose;
use NestScore\Domain\LocationReport;
use NestScore\Domain\Property;
use NestScore\Domain\PropertyType;

defined( 'ABSPATH' ) || exit;

/**
 * Data Mapper: raw WordPress storage (strings in post meta) -> typed Property.
 *
 * Kept free of WordPress function calls on purpose: the repository fetches
 * the raw data, the mapper only converts it. That makes the conversion rules
 * (the error-prone part) unit-testable without WordPress.
 */
final class PropertyMapper {

	/**
	 * @param array<string, mixed> $meta     Meta key => single value.
	 * @param list<string>         $features
	 */
	public function map(
		int $id,
		string $title,
		string $url,
		string $status,
		array $meta,
		string $city = '',
		array $features = array(),
		?string $image_url = null,
	): Property {
		$descriptions = array();

		foreach ( Language::cases() as $language ) {
			$text = $meta[ PropertyMeta::DESCRIPTION_PREFIX . $language->value ] ?? '';

			if ( is_string( $text ) && '' !== trim( $text ) ) {
				$descriptions[ $language->value ] = $text;
			}
		}

		return new Property(
			id: $id,
			title: $title,
			url: $url,
			status: $status,
			type: PropertyType::tryFrom( (string) ( $meta[ PropertyMeta::TYPE ] ?? '' ) ) ?? PropertyType::Apartment,
			purpose: ListingPurpose::tryFrom( (string) ( $meta[ PropertyMeta::PURPOSE ] ?? '' ) ) ?? ListingPurpose::Sale,
			price: $this->positive_int( $meta[ PropertyMeta::PRICE ] ?? null ),
			area: $this->positive_float( $meta[ PropertyMeta::AREA ] ?? null ),
			rooms: $this->positive_float( $meta[ PropertyMeta::ROOMS ] ?? null ),
			floor: is_numeric( $meta[ PropertyMeta::FLOOR ] ?? null ) ? (int) $meta[ PropertyMeta::FLOOR ] : null,
			address: is_string( $meta[ PropertyMeta::ADDRESS ] ?? null ) ? $meta[ PropertyMeta::ADDRESS ] : '',
			city: $city,
			coordinates: $this->coordinates( $meta[ PropertyMeta::LAT ] ?? null, $meta[ PropertyMeta::LNG ] ?? null ),
			location: $this->location( $meta[ PropertyMeta::LOCATION ] ?? null ),
			features: $features,
			image_url: $image_url,
			descriptions: $descriptions,
		);
	}

	public function coordinates( mixed $lat, mixed $lng ): ?Coordinates {
		// 0,0 is the default meta value ("not geocoded yet"), not a real address in the Gulf of Guinea.
		if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) || ( 0.0 === (float) $lat && 0.0 === (float) $lng ) ) {
			return null;
		}

		return Coordinates::try_from( $lat, $lng );
	}

	/**
	 * Public: theme adapters (ListingSource) read the same JSON from their posts.
	 */
	public function location( mixed $json ): ?LocationReport {
		if ( ! is_string( $json ) || '' === $json ) {
			return null;
		}

		$data = json_decode( $json, true );

		return is_array( $data ) ? LocationReport::from_array( $data ) : null;
	}

	private function positive_int( mixed $value ): ?int {
		return is_numeric( $value ) && (int) $value > 0 ? (int) $value : null;
	}

	private function positive_float( mixed $value ): ?float {
		return is_numeric( $value ) && (float) $value > 0 ? (float) $value : null;
	}
}
