<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Container\Container;
use NestScore\Domain\PropertyRepository;
use NestScore\WordPress\PropertyMeta;
use NestScore\WordPress\PropertyPostType;
use NestScore\WordPress\Taxonomies;
use NestScore\WordPress\WpPropertyRepository;

defined( 'ABSPATH' ) || exit;

/**
 * The listing data model: post type, taxonomies, meta and the repository.
 */
final class PropertyServiceProvider extends AbstractServiceProvider {

	protected array $hookables = array(
		PropertyPostType::class,
		Taxonomies::class,
		PropertyMeta::class,
	);

	public function register( Container $container ): void {
		// "Whoever asks for the interface gets the WordPress implementation."
		$container->singleton( PropertyRepository::class, WpPropertyRepository::class );
	}
}
