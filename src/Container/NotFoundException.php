<?php

declare(strict_types=1);

namespace NestScore\Container;

defined( 'ABSPATH' ) || exit;

/**
 * Thrown when nothing is registered for an id and it is not an existing class.
 */
final class NotFoundException extends ContainerException {

	public static function for_id( string $id ): self {
		return new self( sprintf( 'No binding or class found for "%s".', $id ) );
	}
}
