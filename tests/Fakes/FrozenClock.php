<?php

declare(strict_types=1);

namespace NestScore\Tests\Fakes;

use DateTimeImmutable;
use NestScore\Support\Clock;

/**
 * Time stands still until a test moves it forward.
 */
final class FrozenClock implements Clock {

	public function __construct( private DateTimeImmutable $now = new DateTimeImmutable( '2026-11-10T12:00:00+00:00' ) ) {}

	public function now(): DateTimeImmutable {
		return $this->now;
	}

	public function advance( string $modifier ): void {
		$this->now = $this->now->modify( $modifier );
	}
}
