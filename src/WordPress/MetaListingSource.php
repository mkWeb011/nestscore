<?php

declare(strict_types=1);

namespace NestScore\WordPress;

use NestScore\Domain\Coordinates;
use NestScore\Domain\ListingPurpose;
use NestScore\Domain\Property;
use NestScore\Domain\PropertyType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Template Method base for ListingSources that read post meta.
 *
 * to_property() is the fixed algorithm (title, URL, image, our location data);
 * subclasses only answer small questions: "where are the coordinates?",
 * "which key holds the price?". A whole theme adapter is then ~40 lines of data.
 */
abstract class MetaListingSource implements ListingSource {

	public function __construct( protected readonly PropertyMapper $mapper ) {}

	/**
	 * @param array<string, mixed> $meta
	 */
	abstract protected function coordinates( array $meta ): ?Coordinates;

	/**
	 * @param array<string, mixed> $meta
	 */
	protected function price( array $meta ): ?int {
		return null;
	}

	/**
	 * @param array<string, mixed> $meta
	 */
	protected function area( array $meta ): ?float {
		return null;
	}

	/**
	 * @param array<string, mixed> $meta
	 */
	protected function rooms( array $meta ): ?float {
		return null;
	}

	/**
	 * @param array<string, mixed> $meta
	 */
	protected function address( array $meta ): string {
		return '';
	}

	/**
	 * @param array<string, mixed> $meta
	 */
	protected function city( WP_Post $post, array $meta ): string {
		return '';
	}

	/**
	 * @param array<string, mixed> $meta
	 */
	protected function type( WP_Post $post, array $meta ): PropertyType {
		return PropertyType::Apartment;
	}

	/**
	 * @param array<string, mixed> $meta
	 */
	protected function purpose( WP_Post $post, array $meta ): ListingPurpose {
		return ListingPurpose::Sale;
	}

	final public function to_property( WP_Post $post, array $meta ): ?Property {
		$image = get_the_post_thumbnail_url( $post, 'medium_large' );

		return new Property(
			id: $post->ID,
			title: get_the_title( $post ),
			url: (string) get_permalink( $post ),
			status: $post->post_status,
			type: $this->type( $post, $meta ),
			purpose: $this->purpose( $post, $meta ),
			price: $this->price( $meta ),
			area: $this->area( $meta ),
			rooms: $this->rooms( $meta ),
			address: $this->address( $meta ),
			city: $this->city( $post, $meta ),
			coordinates: $this->coordinates( $meta ),
			location: $this->mapper->location( $meta[ PropertyMeta::LOCATION ] ?? null ),
			image_url: is_string( $image ) && '' !== $image ? $image : null,
			coordinates_locked: true,
		);
	}

	/**
	 * Themes store numbers as text: "189000", "189.000", "1,250.50", "€ 189 000".
	 * The LAST "." or "," followed by 1-2 digits is a decimal separator; every other
	 * separator is a thousands separator.
	 */
	public static function number( mixed $value ): ?float {
		if ( is_int( $value ) || is_float( $value ) ) {
			return $value > 0 ? (float) $value : null;
		}

		if ( ! is_string( $value ) ) {
			return null;
		}

		$clean = preg_replace( '/[^\d.,]/', '', $value ) ?? '';

		if ( '' === $clean ) {
			return null;
		}

		if ( 1 === preg_match( '/[.,](\d{1,2})$/', $clean, $match ) ) {
			$integer = preg_replace( '/[.,]/', '', substr( $clean, 0, -strlen( $match[0] ) ) ) ?? '';
			$number  = (float) ( $integer . '.' . $match[1] );
		} else {
			$number = (float) ( preg_replace( '/[.,]/', '', $clean ) ?? '' );
		}

		return $number > 0 ? $number : null;
	}

	/**
	 * Several themes keep the map position in ONE field: "44.8125,20.4612,15" (lat,lng,zoom).
	 */
	public static function split_coordinates( mixed $value ): ?Coordinates {
		if ( ! is_string( $value ) || ! str_contains( $value, ',' ) ) {
			return null;
		}

		$parts = array_map( 'trim', explode( ',', $value ) );

		return Coordinates::try_from( $parts[0] ?? null, $parts[1] ?? null );
	}

	/**
	 * First term name of a taxonomy, or '' when the taxonomy does not exist.
	 */
	protected function first_term( int $post_id, string $taxonomy ): string {
		$terms = taxonomy_exists( $taxonomy ) ? get_the_terms( $post_id, $taxonomy ) : false;

		return is_array( $terms ) && isset( $terms[0]->name ) ? (string) $terms[0]->name : '';
	}
}
