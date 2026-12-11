<?php

declare(strict_types=1);

namespace NestScore\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregates listings per city (used by `wp nestscore stats`). Pure logic, no WordPress.
 */
final class PropertyStats {

	/**
	 * @param iterable<Property>              $properties
	 * @param (\Closure(Property): ?int)|null $score_of   Score of one listing; stats stay pure, the caller decides how to score.
	 * @return list<array{city: string, count: int, avg_price: int|null, avg_price_m2: int|null, avg_score: int|null}>
	 */
	public static function per_city( iterable $properties, ?\Closure $score_of = null ): array {
		/** @var array<string, array{count: int, prices: list<int>, per_m2: list<float>, scores: list<int>}> $buckets */
		$buckets = array();

		foreach ( $properties as $property ) {
			$city = '' !== $property->city ? $property->city : '—';

			$buckets[ $city ] ??= array(
				'count'  => 0,
				'prices' => array(),
				'per_m2' => array(),
				'scores' => array(),
			);

			++$buckets[ $city ]['count'];

			if ( null !== $property->price ) {
				$buckets[ $city ]['prices'][] = $property->price;
			}

			$per_m2 = $property->price_per_square_meter();

			if ( null !== $per_m2 ) {
				$buckets[ $city ]['per_m2'][] = $per_m2;
			}

			$score = null === $score_of ? null : $score_of( $property );

			if ( null !== $score ) {
				$buckets[ $city ]['scores'][] = $score;
			}
		}

		$rows = array();

		foreach ( $buckets as $city => $bucket ) {
			$rows[] = array(
				'city'         => $city,
				'count'        => $bucket['count'],
				'avg_price'    => self::average( $bucket['prices'] ),
				'avg_price_m2' => self::average( $bucket['per_m2'] ),
				'avg_score'    => self::average( $bucket['scores'] ),
			);
		}

		usort( $rows, static fn ( array $a, array $b ): int => $b['count'] <=> $a['count'] );

		return $rows;
	}

	/**
	 * @param list<int|float> $values
	 */
	private static function average( array $values ): ?int {
		return array() === $values ? null : (int) round( array_sum( $values ) / count( $values ) );
	}
}
