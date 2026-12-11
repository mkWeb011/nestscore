<?php

declare(strict_types=1);

namespace NestScore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Everything a service may need to know about the plugin's location.
 * Injected instead of using global constants or calling plugin_dir_url() everywhere.
 */
final readonly class PluginContext {

	public string $dir;
	public string $url;
	public string $basename;

	public function __construct(
		public string $file,
		public string $version,
	) {
		$this->dir      = plugin_dir_path( $file );
		$this->url      = plugin_dir_url( $file );
		$this->basename = plugin_basename( $file );
	}

	public function path( string $relative = '' ): string {
		return $this->dir . ltrim( $relative, '/' );
	}

	public function url( string $relative = '' ): string {
		return $this->url . ltrim( $relative, '/' );
	}
}
