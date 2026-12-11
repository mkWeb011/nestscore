<?php

declare(strict_types=1);

namespace NestScore\Support;

use DateTimeImmutable;

defined( 'ABSPATH' ) || exit;

/**
 * "What time is it?" as a dependency (same idea as PSR-20 ClockInterface).
 * Tests inject a frozen clock, so time-dependent code is deterministic.
 */
interface Clock {

	public function now(): DateTimeImmutable;
}
