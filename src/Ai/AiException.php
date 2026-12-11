<?php

declare(strict_types=1);

namespace NestScore\Ai;

use RuntimeException;

defined( 'ABSPATH' ) || exit;

final class AiException extends RuntimeException {

	public static function unavailable(): self {
		return new self( 'No AI provider is configured. Open Settings > Connectors, or switch NestScore to demo mode.' );
	}

	public static function provider_error( string $message ): self {
		return new self( sprintf( 'The AI provider returned an error: %s', $message ) );
	}

	public static function empty_response(): self {
		return new self( 'The AI provider returned an empty response.' );
	}
}
