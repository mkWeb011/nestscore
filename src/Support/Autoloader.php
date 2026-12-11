<?php

declare(strict_types=1);

namespace NestScore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal PSR-4 autoloader.
 *
 * Composer generates the same thing in vendor/autoload.php. We keep this
 * fallback so the plugin works from a plain ZIP without running Composer.
 */
final class Autoloader {

	private readonly string $prefix;
	private readonly string $base_dir;

	public function __construct( string $root_namespace, string $base_dir ) {
		$this->prefix   = trim( $root_namespace, '\\' ) . '\\';
		$this->base_dir = rtrim( $base_dir, '/\\' ) . DIRECTORY_SEPARATOR;
	}

	public function register(): void {
		spl_autoload_register( $this->load( ... ) );
	}

	/**
	 * NestScore\Geo\NominatimGeocoder -> src/Geo/NominatimGeocoder.php
	 */
	public function load( string $class_name ): void {
		if ( ! str_starts_with( $class_name, $this->prefix ) ) {
			return; // Not our namespace: let other autoloaders try.
		}

		$relative = substr( $class_name, strlen( $this->prefix ) );
		$file     = $this->base_dir . str_replace( '\\', DIRECTORY_SEPARATOR, $relative ) . '.php';

		if ( is_file( $file ) ) {
			require $file;
		}
	}
}
