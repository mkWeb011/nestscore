<?php

declare(strict_types=1);

namespace NestScore\Tests\Fakes;

use NestScore\Domain\Coordinates;
use NestScore\Domain\ListingPurpose;
use NestScore\Domain\LocationReport;
use NestScore\Domain\Property;
use NestScore\Domain\PropertyType;

/**
 * Test data builder: sensible defaults, override only what a test cares about.
 * Laravel equivalent: model factories (Property::factory()->make([...])).
 */
final class PropertyFactory {

	public static function make(
		int $id = 1,
		string $title = 'Dvosoban stan na Vračaru',
		string $status = 'publish',
		PropertyType $type = PropertyType::Apartment,
		ListingPurpose $purpose = ListingPurpose::Sale,
		?int $price = 185000,
		?float $area = 54.5,
		?float $rooms = 2.0,
		?int $floor = 3,
		string $address = 'Njegoševa 12',
		string $city = 'Beograd',
		?Coordinates $coordinates = null,
		?LocationReport $location = null,
		array $features = array( 'Lift', 'Terasa' ),
	): Property {
		return new Property(
			id: $id,
			title: $title,
			url: 'https://example.test/properties/' . $id,
			status: $status,
			type: $type,
			purpose: $purpose,
			price: $price,
			area: $area,
			rooms: $rooms,
			floor: $floor,
			address: $address,
			city: $city,
			coordinates: $coordinates,
			location: $location,
			features: $features,
		);
	}
}
