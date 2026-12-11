<?php

declare(strict_types=1);

namespace NestScore\Contracts;

use NestScore\Container\Container;

defined( 'ABSPATH' ) || exit;

/**
 * One provider per feature module (Geo, REST, AI ...).
 */
interface ServiceProvider {

	/** Phase 1: only bind() / singleton(). Do not resolve services here. */
	public function register( Container $container ): void;

	/** Phase 2: all bindings exist; resolve services and attach hooks. */
	public function boot( Container $container ): void;
}
