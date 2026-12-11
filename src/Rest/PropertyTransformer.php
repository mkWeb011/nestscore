<?php

declare(strict_types=1);

namespace NestScore\Rest;

use NestScore\Domain\Amenity;
use NestScore\Domain\LocationReport;
use NestScore\Domain\LocationScore;
use NestScore\Domain\Property;
use NestScore\Geo\ScoreProfiles;
use NestScore\Support\Formatter;

defined( 'ABSPATH' ) || exit;

/**
 * Property -> array for JSON (REST API) and for templates.
 *
 * The ONE place that decides the public shape of a listing. REST, the card
 * template and the AI abilities all use it, so they can never disagree.
 */
final class PropertyTransformer {

	public function __construct( private readonly ScoreProfiles $profiles ) {}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array( Property $property, ?string $profile = null ): array {
		$per_m2 = $property->price_per_square_meter();

		return array(
			'id'              => $property->id,
			'title'           => $property->title,
			'url'             => $property->url,
			'type'            => array(
				'value' => $property->type->value,
				'label' => $property->type->label(),
			),
			'purpose'         => array(
				'value' => $property->purpose->value,
				'label' => $property->purpose->label(),
			),
			'price'           => $property->price,
			'price_formatted' => Formatter::price( $property->price ),
			'price_per_m2'    => $per_m2,
			'area'            => $property->area,
			'area_formatted'  => Formatter::area( $property->area ),
			'rooms'           => $property->rooms,
			'rooms_formatted' => Formatter::number( $property->rooms ),
			'floor'           => $property->floor,
			'address'         => $property->address,
			'city'            => $property->city,
			'features'        => $property->features,
			'image'           => $property->image_url,
			'location'        => null === $property->coordinates ? null : array(
				'lat' => $property->coordinates->lat,
				'lng' => $property->coordinates->lng,
			),
			'location_score'  => null === $property->location ? null : $this->location_score( $property->location, $profile ),
		);
	}

	/**
	 * Score of the requested profile + category details + every profile's total.
	 *
	 * @return array<string, mixed>
	 */
	public function location_score( LocationReport $report, ?string $profile = null ): array {
		$score      = $this->profiles->score( $report, $profile );
		$categories = array();

		foreach ( Amenity::cases() as $amenity ) {
			$nearest                         = $report->nearest( $amenity );
			$categories[ $amenity->value ] = array(
				'label'   => $amenity->label(),
				'score'   => $score->category( $amenity ),
				'count'   => $report->count_for( $amenity ),
				'nearest' => null === $nearest ? null : array(
					'name'     => $nearest->display_name(),
					'minutes'  => $nearest->rounded_minutes(),
					'distance' => $nearest->distance,
				),
			);
		}

		return array(
			'total'         => $score->total,
			'grade'         => $score->grade(),
			'profile'       => $score->profile->slug,
			'label'         => $score->profile->label,
			'estimated'     => $report->is_estimated(),
			'radius'        => $report->radius,
			'calculated_at' => $report->calculated_at->format( DATE_ATOM ),
			'categories'    => $categories,
			'profiles'      => array_map(
				static fn ( LocationScore $one ): array => array(
					'label' => $one->profile->label,
					'total' => $one->total,
					'grade' => $one->grade(),
				),
				$this->profiles->score_all( $report )
			),
		);
	}

	/**
	 * Compact shape for AI agents (Abilities API): fewer tokens, same truth.
	 *
	 * @return array<string, mixed>
	 */
	public function to_summary( Property $property ): array {
		$nearest = array();

		if ( null !== $property->location ) {
			foreach ( Amenity::cases() as $amenity ) {
				$nearest[ $amenity->value ] = $property->location->nearest( $amenity )?->rounded_minutes();
			}
		}

		return array(
			'id'             => $property->id,
			'title'          => $property->title,
			'url'            => $property->url,
			'type'           => $property->type->value,
			'purpose'        => $property->purpose->value,
			'price_eur'      => $property->price,
			'area_m2'        => $property->area,
			'rooms'          => $property->rooms,
			'city'           => $property->city,
			'location_score' => null === $property->location ? null : $this->profiles->score( $property->location )->total,
			'walk_minutes'   => $nearest,
		);
	}
}
