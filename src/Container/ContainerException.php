<?php

declare(strict_types=1);

namespace NestScore\Container;

use RuntimeException;

defined( 'ABSPATH' ) || exit;

/**
 * Thrown when the container knows the id but cannot build it.
 * Named constructors (static factories) keep the messages in one place.
 */
class ContainerException extends RuntimeException {

	/**
	 * @param string $chain Ids already being resolved, joined with " -> ".
	 */
	public static function circular( string $id, string $chain ): self {
		return new self(
			sprintf( 'Circular dependency while resolving "%s": %s -> %s', $id, $chain, $id )
		);
	}

	public static function not_instantiable( string $id ): self {
		return new self( sprintf( '"%s" is not instantiable (interface or abstract class without a binding?).', $id ) );
	}

	public static function unresolvable( string $class_name, string $parameter ): self {
		return new self( sprintf( 'Cannot resolve parameter $%s of %s::__construct().', $parameter, $class_name ) );
	}
}
