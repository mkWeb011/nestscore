<?php

declare(strict_types=1);

namespace NestScore\Http;

use RuntimeException;

defined( 'ABSPATH' ) || exit;

final class HttpException extends RuntimeException {

	public static function transport( string $url, string $reason ): self {
		return new self( sprintf( 'Request to %s failed: %s', $url, $reason ) );
	}

	public static function status( string $url, int $status ): self {
		return new self( sprintf( 'Request to %s returned HTTP %d.', $url, $status ), $status );
	}

	public static function invalid_json( string $url ): self {
		return new self( sprintf( 'Response from %s is not a valid JSON object/array.', $url ) );
	}
}
