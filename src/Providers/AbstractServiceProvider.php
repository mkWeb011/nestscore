<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Container\Container;
use NestScore\Contracts\HasHooks;
use NestScore\Contracts\ServiceProvider;
use NestScore\Support\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * Template Method pattern: subclasses list their hookable services,
 * this base class resolves them and calls hooks() on each one.
 */
abstract class AbstractServiceProvider implements ServiceProvider {

	/** @var list<class-string<HasHooks>> */
	protected array $hookables = array();

	public function register( Container $container ): void {
		// Optional in subclasses.
	}

	public function boot( Container $container ): void {
		$hooks = $container->get( Hooks::class );

		foreach ( $this->hookables as $class_name ) {
			$service = $container->get( $class_name );

			if ( $service instanceof HasHooks ) {
				$service->hooks( $hooks );
			}
		}
	}
}
