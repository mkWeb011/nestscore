<?php

declare(strict_types=1);

namespace NestScore\Domain;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Value Object: who the score is for. A family weighs schools and playgrounds,
 * a student weighs transport and cafés. Same facts, different weights.
 *
 * The free plugin ships one profile ("Everyone"); add-ons register more with
 * the `nestscore_score_profiles` filter (see Geo\ScoreProfiles).
 */
final readonly class ScoreProfile {

	public const BALANCED = 'balanced';

	/** @var array<string, int> Amenity value => weight >= 0. Missing categories weigh 0. */
	public array $weights;

	/**
	 * @param array<string, int> $weights
	 */
	public function __construct(
		public string $slug,
		public string $label,
		array $weights,
		public string $description = '',
	) {
		if ( 1 !== preg_match( '/^[a-z0-9_-]{1,40}$/', $slug ) ) {
			throw new InvalidArgumentException( sprintf( 'Invalid profile slug "%s".', esc_html( $slug ) ) );
		}

		$clean = array();

		foreach ( Amenity::cases() as $amenity ) {
			$clean[ $amenity->value ] = max( 0, (int) ( $weights[ $amenity->value ] ?? 0 ) );
		}

		if ( 0 === array_sum( $clean ) ) {
			throw new InvalidArgumentException( sprintf( 'Profile "%s" needs at least one weight above 0.', esc_html( $slug ) ) );
		}

		$this->weights = $clean;
	}

	public static function balanced(): self {
		$weights = array();

		foreach ( Amenity::cases() as $amenity ) {
			$weights[ $amenity->value ] = $amenity->weight();
		}

		return new self( self::BALANCED, __( 'Everyone', 'nestscore' ), $weights, __( 'A balanced mix of everyday needs.', 'nestscore' ) );
	}

	public function weight_for( Amenity $amenity ): int {
		return $this->weights[ $amenity->value ];
	}

	public function total_weight(): int {
		return array_sum( $this->weights );
	}
}
