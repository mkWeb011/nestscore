<?php

declare(strict_types=1);

namespace NestScore;

use NestScore\Container\Container;
use NestScore\Contracts\ServiceProvider;
use NestScore\Providers\AdminServiceProvider;
use NestScore\Providers\AiServiceProvider;
use NestScore\Providers\BlockServiceProvider;
use NestScore\Providers\CliServiceProvider;
use NestScore\Providers\CoreServiceProvider;
use NestScore\Providers\GeoServiceProvider;
use NestScore\Providers\PropertyServiceProvider;
use NestScore\Providers\RestServiceProvider;
use NestScore\Support\PluginContext;

defined( 'ABSPATH' ) || exit;

/**
 * Application kernel.
 *
 * Its only job is to run every ServiceProvider in two passes:
 * 1. register() - describe HOW to build services (bindings), build nothing yet
 * 2. boot()     - every binding now exists, so services can be built and hooked into WordPress
 *
 * Laravel's Illuminate\Foundation\Application does exactly the same.
 */
final class Plugin {

	/** @var list<class-string<ServiceProvider>> */
	public const PROVIDERS = array(
		CoreServiceProvider::class,
		PropertyServiceProvider::class,
		GeoServiceProvider::class,
		RestServiceProvider::class,
		AiServiceProvider::class,
		BlockServiceProvider::class,
		AdminServiceProvider::class,
		CliServiceProvider::class,
	);

	private bool $booted = false;

	/**
	 * @param list<class-string<ServiceProvider>> $providers
	 */
	public function __construct(
		private readonly Container $container,
		private readonly array $providers = self::PROVIDERS,
	) {}

	public static function create( string $plugin_file, string $version ): self {
		$container = new Container();
		$container->instance( Container::class, $container );
		$container->instance( PluginContext::class, new PluginContext( $plugin_file, $version ) );

		return new self( $container );
	}

	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$providers = array();

		/**
		 * Add-ons plug into the SAME container by adding their own providers here,
		 * like a Laravel package does with its ServiceProvider.
		 *
		 * @param list<class-string<ServiceProvider>> $providers
		 */
		foreach ( (array) apply_filters( 'nestscore_service_providers', $this->providers ) as $provider_class ) {
			if ( is_string( $provider_class ) && is_subclass_of( $provider_class, ServiceProvider::class ) ) {
				$providers[] = new $provider_class();
			}
		}

		foreach ( $providers as $provider ) {
			$provider->register( $this->container );
		}

		foreach ( $providers as $provider ) {
			$provider->boot( $this->container );
		}

		$this->booted = true;

		/**
		 * Fires once every service is registered and hooked.
		 *
		 * @param Container $container The plugin's container.
		 */
		do_action( 'nestscore_booted', $this->container );
	}

	public function container(): Container {
		return $this->container;
	}
}
