<?php

declare(strict_types=1);

namespace NestScore\Container;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;

defined( 'ABSPATH' ) || exit;

/**
 * Dependency Injection container with autowiring.
 *
 * - bind():      a factory that creates a NEW object on every get()
 * - singleton(): a factory whose result is created once and reused
 * - instance():  register an object that already exists
 * - get():       resolve by id; unknown concrete classes are autowired via Reflection
 *
 * The API mirrors Laravel's Illuminate\Container\Container (bind/singleton/instance/make).
 */
final class Container {

	/** @var array<string, array{factory: Closure(Container): object, shared: bool}> */
	private array $bindings = array();

	/** @var array<string, object> */
	private array $instances = array();

	/** @var array<string, true> Ids currently being resolved (circular dependency guard). */
	private array $resolving = array();

	/**
	 * @param string                                   $id       Usually an interface or class name.
	 * @param (Closure(Container): object)|string|null $concrete Factory closure, class name, or null (= $id itself).
	 */
	public function bind( string $id, Closure|string|null $concrete = null, bool $shared = false ): void {
		$concrete ??= $id;

		$factory = $concrete instanceof Closure
			? $concrete
			: static fn ( Container $container ): object => $container->build( $concrete );

		$this->bindings[ $id ] = array(
			'factory' => $factory,
			'shared'  => $shared,
		);

		unset( $this->instances[ $id ] );
	}

	/**
	 * @param (Closure(Container): object)|string|null $concrete
	 */
	public function singleton( string $id, Closure|string|null $concrete = null ): void {
		$this->bind( $id, $concrete, true );
	}

	public function instance( string $id, object $instance ): void {
		$this->instances[ $id ] = $instance;
	}

	public function has( string $id ): bool {
		return isset( $this->instances[ $id ] ) || isset( $this->bindings[ $id ] ) || class_exists( $id );
	}

	/**
	 * @template T of object
	 * @param class-string<T>|string $id
	 * @return ($id is class-string<T> ? T : object)
	 *
	 * @throws ContainerException When the id cannot be built.
	 * @throws NotFoundException  When nothing is registered for the id.
	 */
	public function get( string $id ): object {
		if ( isset( $this->instances[ $id ] ) ) {
			return $this->instances[ $id ];
		}

		if ( isset( $this->resolving[ $id ] ) ) {
			throw ContainerException::circular( esc_html( $id ), esc_html( implode( ' -> ', array_keys( $this->resolving ) ) ) );
		}

		$this->resolving[ $id ] = true;

		try {
			if ( ! isset( $this->bindings[ $id ] ) ) {
				return $this->build( $id );
			}

			$binding = $this->bindings[ $id ];
			$object  = ( $binding['factory'] )( $this );

			if ( $binding['shared'] ) {
				$this->instances[ $id ] = $object;
			}

			return $object;
		} finally {
			unset( $this->resolving[ $id ] );
		}
	}

	/**
	 * Autowiring: read the constructor with Reflection and resolve each parameter.
	 */
	private function build( string $class_name ): object {
		if ( ! class_exists( $class_name ) ) {
			throw NotFoundException::for_id( esc_html( $class_name ) );
		}

		$reflection = new ReflectionClass( $class_name );

		if ( ! $reflection->isInstantiable() ) {
			throw ContainerException::not_instantiable( esc_html( $class_name ) );
		}

		$constructor = $reflection->getConstructor();

		if ( null === $constructor ) {
			return new $class_name();
		}

		$arguments = array_map(
			fn ( ReflectionParameter $parameter ): mixed => $this->resolve_parameter( $parameter, $class_name ),
			$constructor->getParameters()
		);

		return $reflection->newInstanceArgs( $arguments );
	}

	private function resolve_parameter( ReflectionParameter $parameter, string $class_name ): mixed {
		$type = $parameter->getType();

		$dependency = $type instanceof ReflectionNamedType && ! $type->isBuiltin() ? $type->getName() : null;

		// 1) Explicitly registered: always use the binding.
		if ( null !== $dependency && $this->is_registered( $dependency ) ) {
			return $this->get( $dependency );
		}

		// 2) The class author provided a default: respect it (e.g. ?Closure $sleeper = null).
		if ( $parameter->isDefaultValueAvailable() ) {
			return $parameter->getDefaultValue();
		}

		// 3) A concrete class we can build ourselves: autowire it.
		if ( null !== $dependency && $this->is_buildable( $dependency ) ) {
			return $this->get( $dependency );
		}

		if ( null !== $type && $type->allowsNull() ) {
			return null;
		}

		throw ContainerException::unresolvable( esc_html( $class_name ), esc_html( $parameter->getName() ) );
	}

	private function is_registered( string $id ): bool {
		return isset( $this->instances[ $id ] ) || isset( $this->bindings[ $id ] );
	}

	private function is_buildable( string $id ): bool {
		return class_exists( $id ) && ( new ReflectionClass( $id ) )->isInstantiable();
	}
}
