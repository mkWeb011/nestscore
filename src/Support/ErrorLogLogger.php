<?php

declare(strict_types=1);

namespace NestScore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Writes to wp-content/debug.log when WP_DEBUG_LOG is enabled.
 */
final class ErrorLogLogger implements Logger {

	public function __construct( private readonly bool $enabled ) {}

	public function info( string $message, array $context = array() ): void {
		$this->write( 'INFO', $message, $context );
	}

	public function warning( string $message, array $context = array() ): void {
		$this->write( 'WARNING', $message, $context );
	}

	/** @param array<string, mixed> $context */
	private function write( string $level, string $message, array $context ): void {
		if ( ! $this->enabled ) {
			return;
		}

		$suffix = array() === $context ? '' : ' ' . (string) wp_json_encode( $context );

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional debug logging.
		error_log( sprintf( '[NestScore] %s: %s%s', $level, $message, $suffix ) );
	}
}
