<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Cache\Cache;
use NestScore\Cache\TransientCache;
use NestScore\Container\Container;
use NestScore\Http\HttpClient;
use NestScore\Http\WpHttpClient;
use NestScore\Support\Clock;
use NestScore\Support\ErrorLogLogger;
use NestScore\Support\Hooks;
use NestScore\Support\Logger;
use NestScore\Support\PluginContext;
use NestScore\Support\Settings;
use NestScore\Support\SystemClock;

defined( 'ABSPATH' ) || exit;

/**
 * Infrastructure every module uses: hooks, settings, cache, HTTP, clock, logger.
 * Here interfaces get their concrete implementation ("binding").
 */
final class CoreServiceProvider extends AbstractServiceProvider {

	public function register( Container $container ): void {
		$container->singleton( Hooks::class );
		$container->singleton( Clock::class, SystemClock::class );
		$container->singleton( Cache::class, TransientCache::class );

		$container->singleton(
			Settings::class,
			static fn (): Settings => Settings::from_array( (array) get_option( Settings::OPTION, array() ) )
		);

		$container->singleton(
			Logger::class,
			static fn (): Logger => new ErrorLogLogger( defined( 'WP_DEBUG_LOG' ) && (bool) WP_DEBUG_LOG )
		);

		$container->singleton(
			HttpClient::class,
			static function ( Container $c ): HttpClient {
				$context  = $c->get( PluginContext::class );
				$settings = $c->get( Settings::class );
				$contact  = '' !== $settings->contact_email ? $settings->contact_email : (string) get_option( 'admin_email' );

				// OpenStreetMap services require an identifying User-Agent with contact info.
				return new WpHttpClient( sprintf( 'NestScore/%s (+%s; %s)', $context->version, home_url(), $contact ) );
			}
		);
	}
}
