<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\PropertyRepository;
use NestScore\Http\HttpException;
use NestScore\Support\Clock;
use NestScore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Application service (use case): "collect location facts for a listing".
 *
 * It orchestrates; it does not do the work itself. Geocoding, finding places,
 * walking times and building the report are delegated to collaborators that
 * each have ONE job (SRP). Cron, REST and WP-CLI all call this same method.
 */
final class PropertyEnricher {

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly Geocoder $geocoder,
		private readonly PlaceFinder $places,
		private readonly LocationReportBuilder $builder,
		private readonly Settings $settings,
		private readonly Clock $clock,
	) {}

	public function enrich( int $property_id, bool $force_geocode = false ): EnrichmentResult {
		// Privacy + WordPress.org guideline 7: no data leaves the site until the owner agreed.
		if ( ! $this->settings->external_services ) {
			return EnrichmentResult::failed( $property_id, __( 'Location services are off. Enable them in NestScore › Settings first.', 'nestscore' ) );
		}

		$property = $this->properties->find( $property_id );

		if ( null === $property ) {
			return EnrichmentResult::failed( $property_id, __( 'Property not found.', 'nestscore' ) );
		}

		try {
			$coordinates = $property->coordinates;

			if ( ! $property->must_keep_coordinates() ) {
				$address = $property->full_address();

				if ( '' === $address ) {
					return EnrichmentResult::failed( $property_id, __( 'Add an address and a city first.', 'nestscore' ) );
				}

				// Only call the geocoder when something actually changed.
				if ( null === $coordinates || $force_geocode || $this->properties->geocoded_address( $property_id ) !== $address ) {
					$coordinates = $this->geocoder->geocode( $address );

					if ( null === $coordinates ) {
						return EnrichmentResult::failed(
							$property_id,
							/* translators: %s: the address that was searched. */
							sprintf( __( 'Address "%s" was not found on the map.', 'nestscore' ), $address )
						);
					}

					$this->properties->save_coordinates( $property_id, $coordinates, $address );
				}
			}

			if ( null === $coordinates ) {
				return EnrichmentResult::failed( $property_id, __( 'This listing has no map position yet.', 'nestscore' ) );
			}

			$radius = $this->settings->search_radius;
			$report = $this->builder->build( $coordinates, $this->places->find( $coordinates, $radius ), $radius, $this->clock->now() );

			$this->properties->save_location( $property_id, $report );

			return EnrichmentResult::success( $property_id, $coordinates, $report );
		} catch ( HttpException $error ) {
			return EnrichmentResult::failed( $property_id, $error->getMessage() );
		}
	}
}
