<?php

declare(strict_types=1);

namespace NestScore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Pure formatting helpers (no WordPress calls), so they are trivially unit-testable.
 */
final class Formatter {

	public static function price( ?int $amount ): string {
		if ( null === $amount || $amount <= 0 ) {
			return '—';
		}

		return number_format( $amount, 0, ',', '.' ) . ' €';
	}

	public static function area( ?float $square_meters ): string {
		if ( null === $square_meters || $square_meters <= 0 ) {
			return '—';
		}

		$decimals = floor( $square_meters ) === $square_meters ? 0 : 1;

		return number_format( $square_meters, $decimals, ',', '.' ) . ' m²';
	}

	public static function number( ?float $value ): string {
		if ( null === $value ) {
			return '—';
		}

		return floor( $value ) === $value ? (string) (int) $value : number_format( $value, 1, ',', '.' );
	}
}
