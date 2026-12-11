<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Amenity;
use NestScore\Domain\Coordinates;
use NestScore\Domain\NearbyPlace;
use NestScore\Http\HttpClient;
use NestScore\Http\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * Finds places around a point with the OpenStreetMap Overpass API (free, no key).
 *
 * ONE request returns every category (a union query); each element is then
 * classified in PHP with Amenity::from_tags(). `out center tags` returns a
 * point for every element: nodes have lat/lon, ways and relations (a park
 * polygon) get their centre.
 */
final class OverpassPlaceFinder implements PlaceFinder {

	public const ENDPOINT = 'https://overpass-api.de/api/interpreter';

	private const DUPLICATE_METERS = 60;

	public function __construct(
		private readonly HttpClient $http,
		private readonly RateLimiter $limiter,
	) {}

	public function find( Coordinates $center, int $radius ): array {
		$this->limiter->throttle( 'overpass', 1000 );

		$data   = $this->http->post_form_json( self::ENDPOINT, array( 'data' => $this->build_query( $center, $radius ) ) );
		$places = array();
		$seen   = array();

		foreach ( (array) ( $data['elements'] ?? array() ) as $element ) {
			$place = is_array( $element ) ? $this->to_place( $element, $center ) : null;

			if ( null === $place || $place->distance > $radius ) {
				continue;
			}

			if ( $this->is_duplicate( $place, $seen ) ) {
				continue;
			}

			$seen[ $place->amenity->value . ':' . mb_strtolower( $place->name ) ][] = $place->coordinates;
			$places[] = $place;
		}

		return $places;
	}

	/**
	 * The same bus stop is often mapped twice (stop + platform, one per direction):
	 * a place with the same name and category within DUPLICATE_METERS is one place.
	 *
	 * @param array<string, list<Coordinates>> $seen
	 */
	private function is_duplicate( NearbyPlace $place, array $seen ): bool {
		if ( '' === $place->name ) {
			return false;
		}

		foreach ( $seen[ $place->amenity->value . ':' . mb_strtolower( $place->name ) ] ?? array() as $other ) {
			if ( $place->coordinates->distance_to( $other ) < self::DUPLICATE_METERS ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Builds Overpass QL, e.g.:
	 *   [out:json][timeout:25];
	 *   (
	 *     nwr["amenity"="pharmacy"](around:800,44.812500,20.461200);
	 *     ...
	 *   );
	 *   out center tags;
	 */
	public function build_query( Coordinates $center, int $radius ): string {
		$around = sprintf( '(around:%d,%.6F,%.6F)', $radius, $center->lat, $center->lng );
		$lines  = array();

		foreach ( Amenity::cases() as $amenity ) {
			foreach ( $amenity->overpass_selectors() as $selector ) {
				$lines[] = '  nwr' . $selector . $around . ';';
			}
		}

		return "[out:json][timeout:25];\n(\n" . implode( "\n", $lines ) . "\n);\nout center tags;";
	}

	/**
	 * @param array<mixed> $element One item of the Overpass "elements" array.
	 */
	public function to_place( array $element, Coordinates $center ): ?NearbyPlace {
		$tags    = is_array( $element['tags'] ?? null ) ? $element['tags'] : array();
		$amenity = Amenity::from_tags( $tags );

		if ( null === $amenity ) {
			return null;
		}

		$point       = is_array( $element['center'] ?? null ) ? $element['center'] : $element;
		$coordinates = Coordinates::try_from( $point['lat'] ?? null, $point['lon'] ?? null );

		if ( null === $coordinates ) {
			return null;
		}

		$name = $tags['name'] ?? '';

		return new NearbyPlace(
			$amenity,
			is_string( $name ) ? mb_substr( trim( $name ), 0, 120 ) : '',
			$coordinates,
			(int) round( $center->distance_to( $coordinates ) )
		);
	}
}
