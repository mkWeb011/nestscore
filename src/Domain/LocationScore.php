<?php

declare(strict_types=1);

namespace NestScore\Domain;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Value Object: the result of scoring one LocationReport with one ScoreProfile.
 */
final readonly class LocationScore {

	/**
	 * @param array<string, int> $categories Amenity value => 0-100.
	 */
	public function __construct(
		public ScoreProfile $profile,
		public int $total,
		public array $categories,
	) {
		if ( $total < 0 || $total > 100 ) {
			throw new InvalidArgumentException( sprintf( 'Score must be between 0 and 100, got %d.', (int) $total ) );
		}
	}

	public function grade(): string {
		return match ( true ) {
			$this->total >= 80 => 'A',
			$this->total >= 60 => 'B',
			$this->total >= 40 => 'C',
			$this->total >= 20 => 'D',
			default            => 'E',
		};
	}

	public function category( Amenity $amenity ): int {
		return $this->categories[ $amenity->value ] ?? 0;
	}

	/**
	 * @return array{profile: string, label: string, total: int, grade: string, categories: array<string, int>}
	 */
	public function to_array(): array {
		return array(
			'profile'    => $this->profile->slug,
			'label'      => $this->profile->label,
			'total'      => $this->total,
			'grade'      => $this->grade(),
			'categories' => $this->categories,
		);
	}
}
