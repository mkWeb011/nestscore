<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Cache\Cache;
use NestScore\Container\Container;
use NestScore\Geo\CachedGeocoder;
use NestScore\Geo\EnrichmentScheduler;
use NestScore\Geo\FallbackWalkingTimes;
use NestScore\Geo\Geocoder;
use NestScore\Geo\NominatimGeocoder;
use NestScore\Geo\OpenRouteServiceWalkingTimes;
use NestScore\Geo\OverpassPlaceFinder;
use NestScore\Geo\PlaceFinder;
use NestScore\Geo\ScoreProfiles;
use NestScore\Geo\StraightLineWalkingTimes;
use NestScore\Geo\WalkingTimes;
use NestScore\Http\HttpClient;
use NestScore\Http\RateLimiter;
use NestScore\Support\Logger;
use NestScore\Support\Settings;
use NestScore\WordPress\ListingSources;

defined( 'ABSPATH' ) || exit;

/**
 * Location module. Two decorators are assembled here:
 *   Geocoder     = CachedGeocoder( NominatimGeocoder )
 *   WalkingTimes = FallbackWalkingTimes( OpenRouteService, StraightLine )   (with a key)
 *                = StraightLine                                              (without)
 * Nothing else in the plugin knows which implementation it got.
 */
final class GeoServiceProvider extends AbstractServiceProvider {

	protected array $hookables = array( EnrichmentScheduler::class );

	public function register( Container $container ): void {
		$container->singleton( RateLimiter::class );
		$container->singleton( ScoreProfiles::class );
		$container->singleton( ListingSources::class );
		$container->singleton( PlaceFinder::class, OverpassPlaceFinder::class );

		$container->singleton(
			WalkingTimes::class,
			static function ( Container $c ): WalkingTimes {
				$settings = $c->get( Settings::class );
				$estimate = new StraightLineWalkingTimes();

				if ( ! $settings->has_routing() ) {
					return $estimate;
				}

				return new FallbackWalkingTimes(
					new OpenRouteServiceWalkingTimes( $c->get( HttpClient::class ), $c->get( RateLimiter::class ), $settings->ors_api_key ),
					$estimate,
					$c->get( Logger::class )
				);
			}
		);

		$container->singleton(
			Geocoder::class,
			static function ( Container $c ): Geocoder {
				$settings = $c->get( Settings::class );

				return new CachedGeocoder(
					new NominatimGeocoder( $c->get( HttpClient::class ), $c->get( RateLimiter::class ), $settings->country_code ),
					$c->get( Cache::class ),
					$settings->cache_days * 86400
				);
			}
		);
	}
}
