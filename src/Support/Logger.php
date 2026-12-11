<?php

declare(strict_types=1);

namespace NestScore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Small subset of PSR-3 (Psr\Log\LoggerInterface).
 */
interface Logger {

	/** @param array<string, mixed> $context */
	public function info( string $message, array $context = array() ): void;

	/** @param array<string, mixed> $context */
	public function warning( string $message, array $context = array() ): void;
}
