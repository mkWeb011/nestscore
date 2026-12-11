<?php

declare(strict_types=1);

namespace NestScore\Geo;

defined( 'ABSPATH' ) || exit;

/**
 * Minutes in the same order as the destinations, plus where they came from,
 * so the page can say "estimated" honestly when no routing service was used.
 */
final readonly class WalkingTimeResult {

	/**
	 * @param list<float> $minutes
	 */
	public function __construct(
		public array $minutes,
		public string $source,
	) {}
}
