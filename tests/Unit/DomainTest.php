<?php

declare(strict_types=1);

namespace NestScore\Tests\Unit;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use NestScore\Domain\Amenity;
use NestScore\Domain\Coordinates;
use NestScore\Domain\ListingPurpose;
use NestScore\Domain\LocationScore;
use NestScore\Domain\ScoreProfile;
use NestScore\Domain\PropertyQuery;
use NestScore\Domain\PropertyStats;
use NestScore\Domain\PropertyType;
use NestScore\Tests\Fakes\PropertyFactory;

final class DomainTest extends TestCase {

	public function test_coordinates_reject_impossible_values(): void {
		$this->expectException( InvalidArgumentException::class );

		new Coordinates( 91.0, 20.0 );
	}

	public function test_coordinates_try_from_parses_strings_and_rejects_garbage(): void {
		$this->assertEqualsWithDelta( 44.8125, Coordinates::try_from( '44.8125', '20.4612' )?->lat, 0.0001 );
		$this->assertNull( Coordinates::try_from( 'abc', '20' ) );
		$this->assertNull( Coordinates::try_from( '200', '20' ) );
	}

	public function test_distance_between_belgrade_and_novi_sad_is_about_70_km(): void {
		$belgrade = new Coordinates( 44.8125, 20.4612 );
		$novi_sad = new Coordinates( 45.2671, 19.8335 );

		$this->assertEqualsWithDelta( 70_000, $belgrade->distance_to( $novi_sad ), 3_000 );
	}

	public function test_amenity_weights_sum_to_100(): void {
		$this->assertSame( 100, array_sum( array_map( static fn ( Amenity $a ): int => $a->weight(), Amenity::cases() ) ) );
	}

	public function test_amenity_recognises_osm_tags(): void {
		$this->assertSame( Amenity::Kindergarten, Amenity::from_tags( array( 'amenity' => 'kindergarten' ) ) );
		$this->assertSame( Amenity::Transit, Amenity::from_tags( array( 'highway' => 'bus_stop' ) ) );
		$this->assertSame( Amenity::Park, Amenity::from_tags( array( 'leisure' => 'park' ) ) );
		$this->assertNull( Amenity::from_tags( array( 'amenity' => 'bank' ) ) );
	}

	public function test_score_grades_and_profile_validation(): void {
		$profile = ScoreProfile::balanced();

		$this->assertSame( 'B', ( new LocationScore( $profile, 72, array() ) )->grade() );
		$this->assertSame( 'E', ( new LocationScore( $profile, 5, array() ) )->grade() );
		$this->assertSame( 100, $profile->total_weight() );

		$this->expectException( InvalidArgumentException::class );
		new ScoreProfile( 'empty', 'Empty', array( 'school' => 0 ) );
	}

	public function test_report_staleness(): void {
		$report = \NestScore\Tests\Fakes\ReportFactory::make( array( 'school' => 5 ) ); // Calculated 2026-11-01.

		$this->assertTrue( $report->is_stale( new DateTimeImmutable( '2026-12-10T00:00:00+00:00' ), 30 ) );
		$this->assertFalse( $report->is_stale( new DateTimeImmutable( '2026-11-15T00:00:00+00:00' ), 30 ) );
	}

	public function test_query_from_untrusted_input(): void {
		$query = PropertyQuery::from_array(
			array(
				'nestscore_city'      => 'Novi-Sad',
				'nestscore_type'      => 'house',
				'nestscore_purpose'   => 'castle', // Unknown: ignored, not an error.
				'nestscore_min_price' => '300000',
				'nestscore_max_price' => '100000', // Swapped automatically.
				'nestscore_per_page'  => '999',    // Clamped.
				'nestscore_page'      => '-3',     // Invalid: falls back to 1.
			),
			'nestscore_'
		);

		$this->assertSame( 'novi-sad', $query->city );
		$this->assertSame( PropertyType::House, $query->type );
		$this->assertNull( $query->purpose );
		$this->assertSame( 100000, $query->min_price );
		$this->assertSame( 300000, $query->max_price );
		$this->assertSame( PropertyQuery::MAX_PER_PAGE, $query->per_page );
		$this->assertSame( 1, $query->page );
	}

	public function test_query_rejects_city_slugs_with_unsafe_characters(): void {
		$this->assertNull( PropertyQuery::from_array( array( 'city' => "beograd'; DROP TABLE" ) )->city );
	}

	public function test_property_price_per_square_meter_and_address(): void {
		$property = PropertyFactory::make( price: 100000, area: 50.0 );

		$this->assertSame( 2000.0, $property->price_per_square_meter() );
		$this->assertSame( 'Njegoševa 12, Beograd', $property->full_address() );
		$this->assertNull( PropertyFactory::make( area: null )->price_per_square_meter() );
	}

	public function test_stats_per_city(): void {
		$rows = PropertyStats::per_city(
			array(
				PropertyFactory::make( id: 1, price: 100000, area: 50.0 ),
				PropertyFactory::make( id: 2, price: 200000, area: 100.0 ),
				PropertyFactory::make( id: 3, city: 'Novi Sad', purpose: ListingPurpose::Rent, price: 500 ),
			)
		);

		$this->assertSame( 'Beograd', $rows[0]['city'] );
		$this->assertSame( 2, $rows[0]['count'] );
		$this->assertSame( 150000, $rows[0]['avg_price'] );
		$this->assertSame( 2000, $rows[0]['avg_price_m2'] );
		$this->assertNull( $rows[0]['avg_score'] );
	}
}
