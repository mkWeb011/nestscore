<?php

declare(strict_types=1);

namespace NestScore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use NestScore\Domain\Amenity;
use NestScore\Domain\Coordinates;
use NestScore\Domain\LocationReport;
use NestScore\Domain\NearbyPlace;
use NestScore\Domain\ScoreProfile;
use NestScore\Geo\CachedGeocoder;
use NestScore\Geo\FallbackWalkingTimes;
use NestScore\Geo\Geocoder;
use NestScore\Geo\LocationReportBuilder;
use NestScore\Geo\LocationScorer;
use NestScore\Geo\NominatimGeocoder;
use NestScore\Geo\OpenRouteServiceWalkingTimes;
use NestScore\Geo\OverpassPlaceFinder;
use NestScore\Geo\PropertyEnricher;
use NestScore\Geo\ScoreProfiles;
use NestScore\Geo\StraightLineWalkingTimes;
use NestScore\Geo\WalkingTimeResult;
use NestScore\Geo\WalkingTimes;
use NestScore\Support\Logger;
use NestScore\Http\HttpException;
use NestScore\Http\RateLimiter;
use NestScore\Support\Settings;
use NestScore\Tests\Fakes\ArrayCache;
use NestScore\Tests\Fakes\FakeHttpClient;
use NestScore\Tests\Fakes\FrozenClock;
use NestScore\Tests\Fakes\InMemoryPropertyRepository;
use NestScore\Tests\Fakes\PropertyFactory;
use NestScore\Tests\Fakes\ReportFactory;

final class GeoTest extends TestCase {

	private FakeHttpClient $http;
	private FrozenClock $clock;
	private RateLimiter $limiter;

	protected function setUp(): void {
		$this->http    = new FakeHttpClient();
		$this->clock   = new FrozenClock();
		$this->limiter = new RateLimiter( new ArrayCache(), $this->clock, static function ( int $ms ): void {} );
	}

	public function test_nominatim_parses_first_result_and_sends_country_filter(): void {
		$this->http->queue( array( array( 'lat' => '44.8125449', 'lon' => '20.4612299' ) ) );

		$coordinates = ( new NominatimGeocoder( $this->http, $this->limiter, 'rs' ) )->geocode( 'Knez Mihailova 1, Beograd' );

		$this->assertNotNull( $coordinates );
		$this->assertEqualsWithDelta( 20.4612, $coordinates->lng, 0.0001 );
		$this->assertSame( 'rs', $this->http->requests[0]['query']['countrycodes'] );
		$this->assertSame( 'jsonv2', $this->http->requests[0]['query']['format'] );
	}

	public function test_nominatim_returns_null_when_nothing_found(): void {
		$this->http->queue( array() );

		$this->assertNull( ( new NominatimGeocoder( $this->http, $this->limiter ) )->geocode( 'Nepostojeća 999' ) );
	}

	public function test_cached_geocoder_calls_inner_only_once_per_address(): void {
		$inner = new class() implements Geocoder {
			public int $calls = 0;

			public function geocode( string $address ): ?Coordinates {
				++$this->calls;
				return new Coordinates( 45.0, 20.0 );
			}
		};

		$geocoder = new CachedGeocoder( $inner, new ArrayCache(), 3600 );
		$geocoder->geocode( 'Bulevar 1, Novi Sad' );
		$geocoder->geocode( '  bulevar 1, novi sad ' ); // Same key after normalisation.

		$this->assertSame( 1, $inner->calls );
	}

	public function test_cached_geocoder_also_caches_misses(): void {
		$inner = new class() implements Geocoder {
			public int $calls = 0;

			public function geocode( string $address ): ?Coordinates {
				++$this->calls;
				return null;
			}
		};

		$geocoder = new CachedGeocoder( $inner, new ArrayCache(), 3600 );

		$this->assertNull( $geocoder->geocode( 'typo street' ) );
		$this->assertNull( $geocoder->geocode( 'typo street' ) );
		$this->assertSame( 1, $inner->calls );
	}

	public function test_rate_limiter_waits_for_the_remaining_interval(): void {
		$slept   = array();
		$limiter = new RateLimiter( new ArrayCache(), $this->clock, static function ( int $ms ) use ( &$slept ): void {
			$slept[] = $ms;
		} );

		$this->assertSame( 0, $limiter->throttle( 'api', 1000 ) );
		$this->clock->advance( '+400 milliseconds' );
		$this->assertSame( 600, $limiter->throttle( 'api', 1000 ) );
		$this->assertSame( array( 600 ), $slept );
	}

	public function test_overpass_query_asks_for_centres_and_parses_nodes_and_ways(): void {
		$finder = new OverpassPlaceFinder( $this->http, $this->limiter );
		$center = new Coordinates( 44.8, 20.46 );
		$query  = $finder->build_query( $center, 800 );

		$this->assertStringContainsString( 'nwr["amenity"="pharmacy"](around:800,44.800000,20.460000);', $query );
		$this->assertStringEndsWith( 'out center tags;', $query );

		$this->http->queue(
			array(
				'elements' => array(
					array( 'type' => 'node', 'lat' => 44.801, 'lon' => 20.46, 'tags' => array( 'amenity' => 'school', 'name' => 'OŠ Vuk Karadžić' ) ),
					array( 'type' => 'way', 'center' => array( 'lat' => 44.802, 'lon' => 20.461 ), 'tags' => array( 'leisure' => 'park' ) ),
					array( 'type' => 'node', 'lat' => 44.8005, 'lon' => 20.46, 'tags' => array( 'highway' => 'bus_stop', 'name' => 'Slavija' ) ),
					array( 'type' => 'node', 'lat' => 44.8006, 'lon' => 20.46, 'tags' => array( 'highway' => 'bus_stop', 'name' => 'Slavija' ) ), // Duplicate stop.
					array( 'type' => 'node', 'lat' => 44.801, 'lon' => 20.46, 'tags' => array( 'amenity' => 'bank' ) ), // Not a category.
					array( 'type' => 'node', 'lat' => 44.9, 'lon' => 20.46, 'tags' => array( 'amenity' => 'pharmacy' ) ), // 11 km away.
				),
			)
		);

		$places = $finder->find( $center, 800 );

		$this->assertCount( 3, $places );
		$this->assertSame( Amenity::School, $places[0]->amenity );
		$this->assertSame( 'OŠ Vuk Karadžić', $places[0]->name );
		$this->assertEqualsWithDelta( 111, $places[0]->distance, 2 );
		$this->assertSame( Amenity::Park, $places[1]->amenity );
	}

	public function test_amenity_recognises_all_ten_categories(): void {
		$this->assertCount( 10, Amenity::cases() );
		$this->assertSame( 100, array_sum( array_map( static fn ( Amenity $a ): int => $a->weight(), Amenity::cases() ) ) );
		$this->assertSame( Amenity::Kindergarten, Amenity::from_tags( array( 'amenity' => 'kindergarten' ) ) );
		$this->assertSame( Amenity::Healthcare, Amenity::from_tags( array( 'amenity' => 'dentist' ) ) );
		$this->assertSame( Amenity::Transit, Amenity::from_tags( array( 'railway' => 'tram_stop' ) ) );
		$this->assertSame( Amenity::Fitness, Amenity::from_tags( array( 'leisure' => 'fitness_centre' ) ) );
		$this->assertNull( Amenity::from_tags( array( 'shop' => 'clothes' ) ) );
	}

	public function test_straight_line_estimate_uses_detour_factor_and_walking_speed(): void {
		$origin = new Coordinates( 44.8, 20.46 );
		$to     = new Coordinates( 44.809, 20.46 ); // About 1 000 m north.

		$result = ( new StraightLineWalkingTimes() )->minutes( $origin, array( $to ) );

		// 1000 m * 1.3 / 80 m per minute = 16.3 minutes.
		$this->assertEqualsWithDelta( 16.3, $result->minutes[0], 0.3 );
		$this->assertSame( LocationReport::SOURCE_ESTIMATE, $result->source );
	}

	public function test_openrouteservice_sends_one_matrix_request_in_lng_lat_order(): void {
		$this->http->queue( array( 'durations' => array( array( 300.0, null ) ) ) );

		$ors    = new OpenRouteServiceWalkingTimes( $this->http, $this->limiter, 'test-key-1234567890abcdef' );
		$result = $ors->minutes( new Coordinates( 44.8, 20.46 ), array( new Coordinates( 44.81, 20.47 ), new Coordinates( 44.802, 20.46 ) ) );

		$request = $this->http->requests[0];
		$this->assertSame( OpenRouteServiceWalkingTimes::ENDPOINT, $request['url'] );
		$this->assertSame( array( 20.46, 44.8 ), $request['form']['locations'][0] ); // [lng, lat]!
		$this->assertSame( array( 1, 2 ), $request['form']['destinations'] );
		$this->assertSame( 'test-key-1234567890abcdef', $request['headers']['Authorization'] );
		$this->assertSame( 5.0, $result->minutes[0] );
		$this->assertGreaterThan( 0, $result->minutes[1] ); // null duration -> estimate.
		$this->assertSame( 'openrouteservice', $result->source );
	}

	public function test_fallback_walking_times_survive_a_routing_outage(): void {
		$this->http->queue( HttpException::status( OpenRouteServiceWalkingTimes::ENDPOINT, 429 ) );

		$logger   = new class() implements Logger {
			public array $warnings = array();

			public function info( string $message, array $context = array() ): void {}

			public function warning( string $message, array $context = array() ): void {
				$this->warnings[] = $message;
			}

			public function error( string $message, array $context = array() ): void {}
		};
		$walking  = new FallbackWalkingTimes( new OpenRouteServiceWalkingTimes( $this->http, $this->limiter, 'test-key-1234567890abcdef' ), new StraightLineWalkingTimes(), $logger );
		$result   = $walking->minutes( new Coordinates( 44.8, 20.46 ), array( new Coordinates( 44.801, 20.46 ) ) );

		$this->assertSame( LocationReport::SOURCE_ESTIMATE, $result->source );
		$this->assertCount( 1, $logger->warnings );
	}

	public function test_report_builder_keeps_three_nearest_and_resorts_by_walking_time(): void {
		$origin = new Coordinates( 44.8, 20.46 );
		$found  = array();

		foreach ( array( 100, 200, 300, 400, 500 ) as $index => $meters ) {
			$found[] = new NearbyPlace( Amenity::Pharmacy, 'Apoteka ' . $index, new Coordinates( 44.8 + $meters / 111_000, 20.46 ), $meters );
		}

		// Routing says the straight-line closest pharmacy is across a river: 20 minutes.
		$walking = new class() implements WalkingTimes {
			public array $asked = array();

			public function minutes( Coordinates $origin, array $destinations ): WalkingTimeResult {
				$this->asked[] = count( $destinations );

				return new WalkingTimeResult( array( 20.0, 4.0, 6.0 ), 'openrouteservice' );
			}
		};

		$report = ( new LocationReportBuilder( $walking ) )->build( $origin, $found, 800, $this->clock->now() );

		$this->assertSame( array( 3 ), $walking->asked ); // One batch with the 3 closest only.
		$this->assertSame( 5, $report->count_for( Amenity::Pharmacy ) );
		$this->assertCount( 3, $report->places_for( Amenity::Pharmacy ) );
		$this->assertSame( 'Apoteka 1', $report->nearest( Amenity::Pharmacy )?->name );
		$this->assertSame( 4.0, $report->nearest( Amenity::Pharmacy )?->walk_minutes );
		$this->assertFalse( $report->is_estimated() );
	}

	public function test_scorer_rewards_short_walks_and_fades_out(): void {
		$scorer = new LocationScorer();

		// Within the ideal walk, at saturation: 100. 15 minutes past ideal: only density is left.
		$this->assertSame( 100, $scorer->category( ReportFactory::make( array( 'school' => 5 ), array( 'school' => 2 ) ), Amenity::School ) );
		$this->assertSame( 13, $scorer->category( ReportFactory::make( array( 'school' => 23 ) ), Amenity::School ) );
		$this->assertSame( 0, $scorer->category( ReportFactory::make( array() ), Amenity::School ) );
		$this->assertEqualsWithDelta( 0.5, $scorer->proximity( 15.5, Amenity::School ), 0.001 );
	}

	public function test_profiles_change_the_total_but_not_the_facts(): void {
		$report  = ReportFactory::make( array( 'school' => 3, 'kindergarten' => 3, 'playground' => 2, 'food' => 25 ), array( 'school' => 2, 'kindergarten' => 2, 'playground' => 2 ) );
		$family  = new ScoreProfile( 'family', 'Family', array( 'school' => 40, 'kindergarten' => 30, 'playground' => 30 ) );
		$student = new ScoreProfile( 'student', 'Student', array( 'food' => 50, 'transit' => 50 ) );
		$scorer  = new LocationScorer();

		$this->assertSame( 100, $scorer->score( $report, $family )->total );
		$this->assertLessThan( 10, $scorer->score( $report, $student )->total );
		$this->assertSame( 'A', $scorer->score( $report, $family )->grade() );
	}

	public function test_profile_registry_accepts_valid_addon_profiles_only(): void {
		nestscore_test_reset_filters();
		add_filter(
			ScoreProfiles::FILTER,
			static fn ( array $profiles ): array => array_merge(
				$profiles,
				array( new ScoreProfile( 'family', 'Family', array( 'school' => 1 ) ), 'not a profile', new ScoreProfile( 'balanced', 'Hijack', array( 'food' => 1 ) ) )
			)
		);

		$registry = new ScoreProfiles( new LocationScorer() );

		$this->assertSame( array( 'balanced', 'family' ), array_keys( $registry->all() ) );
		$this->assertSame( 'Everyone', $registry->default()->label ); // The add-on could not replace the default.
		$this->assertSame( 'balanced', $registry->get( 'unknown' )->slug );
		$this->assertCount( 2, $registry->score_all( ReportFactory::make( array( 'school' => 4 ) ) ) );
		nestscore_test_reset_filters();
	}

	public function test_location_report_round_trip_drops_broken_rows(): void {
		$report = ReportFactory::make( array( 'school' => 5, 'park' => 7 ), array(), 'openrouteservice' );
		$data   = $report->to_array();

		$data['places']['school'][] = array( 'amenity' => 'school', 'lat' => 'garbage' );
		$data['places']['park'][]   = array( 'amenity' => 'school', 'lat' => 44.8, 'lng' => 20.4 ); // Wrong category list.

		$copy = LocationReport::from_array( $data );

		$this->assertNotNull( $copy );
		$this->assertCount( 1, $copy->places_for( Amenity::School ) );
		$this->assertCount( 1, $copy->places_for( Amenity::Park ) );
		$this->assertSame( 'openrouteservice', $copy->walk_source );
		$this->assertSame( 5, $copy->nearest( Amenity::School )?->rounded_minutes() );
		$this->assertNull( LocationReport::from_array( array( 'counts' => array() ) ) );
	}

	public function test_enricher_requires_consent_before_any_request(): void {
		$repository = ( new InMemoryPropertyRepository() )->add( PropertyFactory::make( id: 7 ) );

		$result = $this->enricher( $repository, new Settings() )->enrich( 7 );

		$this->assertFalse( $result->ok );
		$this->assertCount( 0, $this->http->requests );
	}

	public function test_enricher_geocodes_finds_places_and_saves_report(): void {
		$repository = ( new InMemoryPropertyRepository() )->add( PropertyFactory::make( id: 7 ) );

		$this->http
			->queue( array( array( 'lat' => '44.80', 'lon' => '20.47' ) ) )
			->queue( array( 'elements' => array( array( 'lat' => 44.801, 'lon' => 20.47, 'tags' => array( 'leisure' => 'park', 'name' => 'Tašmajdan' ) ) ) ) );

		$result = $this->enricher( $repository )->enrich( 7 );

		$this->assertTrue( $result->ok );
		$this->assertSame( 'Tašmajdan', $repository->find( 7 )?->location?->nearest( Amenity::Park )?->name );
		$this->assertTrue( $repository->find( 7 )?->has_location() );
		$this->assertSame( 'Njegoševa 12, Beograd', $repository->geocoded_address( 7 ) );
	}

	public function test_enricher_skips_geocoding_when_address_is_unchanged(): void {
		$repository = ( new InMemoryPropertyRepository() )->add( PropertyFactory::make( id: 7 ) );
		$repository->save_coordinates( 7, new Coordinates( 44.8, 20.47 ), 'Njegoševa 12, Beograd' );

		$this->http->queue( array( 'elements' => array() ) );

		$this->assertTrue( $this->enricher( $repository )->enrich( 7 )->ok );
		$this->assertCount( 1, $this->http->requests ); // Only Overpass, no Nominatim.
	}

	public function test_enricher_never_geocodes_theme_listings_with_their_own_position(): void {
		$theme_listing = new \NestScore\Domain\Property(
			id: 9,
			title: 'Houzez listing',
			url: 'https://example.test/property/9',
			status: 'publish',
			type: \NestScore\Domain\PropertyType::House,
			purpose: \NestScore\Domain\ListingPurpose::Sale,
			address: 'Wrong address the theme never geocoded',
			coordinates: new Coordinates( 45.25, 19.84 ),
			coordinates_locked: true,
		);
		$repository    = ( new InMemoryPropertyRepository() )->add( $theme_listing );

		$this->http->queue( array( 'elements' => array() ) );

		$this->assertTrue( $this->enricher( $repository )->enrich( 9, true )->ok );
		$this->assertCount( 1, $this->http->requests );
		$this->assertSame( OverpassPlaceFinder::ENDPOINT, $this->http->requests[0]['url'] );
	}

	public function test_enricher_reports_failures_instead_of_throwing(): void {
		$repository = ( new InMemoryPropertyRepository() )
			->add( PropertyFactory::make( id: 1, address: '', city: '' ) )
			->add( PropertyFactory::make( id: 2 ) );

		$this->http->queue( HttpException::status( 'https://nominatim.openstreetmap.org/search', 503 ) );

		$this->assertFalse( $this->enricher( $repository )->enrich( 1 )->ok );
		$this->assertStringContainsString( '503', $this->enricher( $repository )->enrich( 2 )->message );
		$this->assertFalse( $this->enricher( $repository )->enrich( 999 )->ok );
	}

	private function enricher( InMemoryPropertyRepository $repository, ?Settings $settings = null ): PropertyEnricher {
		return new PropertyEnricher(
			$repository,
			new NominatimGeocoder( $this->http, $this->limiter ),
			new OverpassPlaceFinder( $this->http, $this->limiter ),
			new LocationReportBuilder( new StraightLineWalkingTimes() ),
			$settings ?? new Settings( external_services: true ),
			$this->clock
		);
	}
}
