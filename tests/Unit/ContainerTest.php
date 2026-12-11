<?php

declare(strict_types=1);

namespace NestScore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use NestScore\Cache\Cache;
use NestScore\Container\Container;
use NestScore\Container\ContainerException;
use NestScore\Container\NotFoundException;
use NestScore\Http\RateLimiter;
use NestScore\Support\Clock;
use NestScore\Tests\Fakes\ArrayCache;
use NestScore\Tests\Fakes\FrozenClock;

final class ContainerTest extends TestCase {

	public function test_autowires_constructor_dependencies(): void {
		$container = new Container();
		$container->singleton( Cache::class, ArrayCache::class );
		$container->singleton( Clock::class, FrozenClock::class );

		$limiter = $container->get( RateLimiter::class );

		$this->assertInstanceOf( RateLimiter::class, $limiter );
	}

	public function test_singleton_returns_same_instance_and_bind_returns_new_ones(): void {
		$container = new Container();
		$container->singleton( 'shared', ArrayCache::class );
		$container->bind( 'fresh', ArrayCache::class );

		$this->assertSame( $container->get( 'shared' ), $container->get( 'shared' ) );
		$this->assertNotSame( $container->get( 'fresh' ), $container->get( 'fresh' ) );
	}

	public function test_closure_factory_receives_the_container(): void {
		$container = new Container();
		$container->instance( 'answer', (object) array( 'value' => 42 ) );
		$container->bind( 'wrapper', static fn ( Container $c ): object => (object) array( 'inner' => $c->get( 'answer' ) ) );

		$this->assertSame( 42, $container->get( 'wrapper' )->inner->value );
	}

	public function test_unbound_interface_throws(): void {
		$this->expectException( ContainerException::class );

		( new Container() )->get( Cache::class );
	}

	public function test_unknown_id_throws_not_found(): void {
		$this->expectException( NotFoundException::class );

		( new Container() )->get( 'does-not-exist' );
	}

	public function test_detects_circular_dependencies(): void {
		$container = new Container();
		$container->bind( 'a', static fn ( Container $c ): object => $c->get( 'b' ) );
		$container->bind( 'b', static fn ( Container $c ): object => $c->get( 'a' ) );

		$this->expectException( ContainerException::class );
		$this->expectExceptionMessage( 'Circular dependency' );

		$container->get( 'a' );
	}
}
