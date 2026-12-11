<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\Coordinates;
use NestScore\Domain\LocationReport;

defined( 'ABSPATH' ) || exit;

/**
 * Result object instead of "return false" or exceptions for expected failures
 * (empty address, address not found). Callers always get a message they can show.
 */
final readonly class EnrichmentResult {

	private function __construct(
		public int $property_id,
		public bool $ok,
		public string $message,
		public ?Coordinates $coordinates = null,
		public ?LocationReport $report = null,
	) {}

	public static function success( int $property_id, Coordinates $coordinates, LocationReport $report ): self {
		return new self( $property_id, true, 'OK', $coordinates, $report );
	}

	public static function failed( int $property_id, string $message ): self {
		return new self( $property_id, false, $message );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'          => $this->property_id,
			'ok'          => $this->ok,
			'message'     => $this->message,
			'coordinates' => null === $this->coordinates ? null : array(
				'lat' => $this->coordinates->lat,
				'lng' => $this->coordinates->lng,
			),
			'report'      => $this->report?->to_array(),
		);
	}
}
