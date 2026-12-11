<?php

declare(strict_types=1);

namespace NestScore\WordPress;

use NestScore\Domain\Coordinates;
use NestScore\Domain\Language;
use NestScore\Domain\LocationReport;
use NestScore\Domain\Property;
use NestScore\Domain\PropertyQuery;
use NestScore\Domain\PropertyRepository;
use NestScore\Domain\PropertySearchResult;
use WP_Post;
use WP_Query;
use WP_Term;

defined( 'ABSPATH' ) || exit;

/**
 * PropertyRepository implemented with WP_Query, post meta and taxonomies.
 * This is the ONLY class that knows how listings are stored.
 */
final class WpPropertyRepository implements PropertyRepository {

	private const BATCH_SIZE = 100;

	public function __construct(
		private readonly PropertyMapper $mapper,
		private readonly ListingSources $sources,
	) {}

	public function find( int $id ): ?Property {
		$post = get_post( $id );

		if ( ! $post instanceof WP_Post ) {
			return null;
		}

		if ( PropertyPostType::NAME === $post->post_type ) {
			return $this->to_property( $post );
		}

		// A listing of a theme (Houzez, RealHomes...) that an add-on taught us to read.
		$source = $this->sources->for_post_type( $post->post_type );

		return $source?->to_property( $post, $this->single_meta( $post->ID ) );
	}

	public function search( PropertyQuery $query ): PropertySearchResult {
		$args = array(
			'post_type'      => PropertyPostType::NAME,
			'post_status'    => 'publish',
			'posts_per_page' => $query->per_page,
			'paged'          => $query->page,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => $this->meta_query( $query ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtering on meta is the feature.
		);

		if ( null !== $query->city ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- city filter.
			$args['tax_query'] = array(
				array(
					'taxonomy' => Taxonomies::CITY,
					'field'    => 'slug',
					'terms'    => $query->city,
				),
			);
		}

		$wp_query = new WP_Query( $args );
		$items    = array_map( $this->to_property( ... ), $this->posts( $wp_query ) );

		return new PropertySearchResult( array_values( $items ), (int) $wp_query->found_posts, $query );
	}

	public function all(): iterable {
		$page = 1;

		do {
			$wp_query = new WP_Query(
				array(
					'post_type'      => PropertyPostType::NAME,
					'post_status'    => 'publish',
					'posts_per_page' => self::BATCH_SIZE,
					'paged'          => $page,
					'orderby'        => 'ID',
					'order'          => 'ASC',
				)
			);

			foreach ( $this->posts( $wp_query ) as $post ) {
				yield $this->to_property( $post );
			}

			++$page;
		} while ( $page <= (int) $wp_query->max_num_pages );
	}

	public function with_location( int $limit ): array {
		$wp_query = new WP_Query(
			array(
				'post_type'      => PropertyPostType::NAME,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'no_found_rows'  => true, // We don't paginate: skip the expensive COUNT query.
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => PropertyMeta::LAT,
						'value'   => 0,
						'compare' => '!=',
						'type'    => 'DECIMAL(10,7)',
					),
				),
			)
		);

		$properties = array_map( $this->to_property( ... ), $this->posts( $wp_query ) );

		return array_values( array_filter( $properties, static fn ( Property $p ): bool => $p->has_location() ) );
	}

	public function ids_needing_enrichment( int $limit, int $max_age_days ): array {
		$wp_query = new WP_Query(
			array(
				'post_type'      => $this->sources->post_types(),
				'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
				'posts_per_page' => $limit * 5, // Over-fetch: freshness is checked in PHP below.
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'orderby'        => 'modified',
				'order'          => 'ASC',
			)
		);

		$now   = new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) );
		$stale = array();

		foreach ( $wp_query->posts as $id ) {
			$property = $this->find( (int) $id );

			if ( null === $property || ( '' === $property->full_address() && ! $property->must_keep_coordinates() ) ) {
				continue;
			}

			if ( null === $property->location || $property->location->is_stale( $now, $max_age_days ) ) {
				$stale[] = $property->id;
			}

			if ( count( $stale ) >= $limit ) {
				break;
			}
		}

		return $stale;
	}

	public function cities(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => Taxonomies::CITY,
				'hide_empty' => true,
			)
		);

		if ( ! is_array( $terms ) ) {
			return array();
		}

		$cities = array();

		foreach ( $terms as $term ) {
			if ( $term instanceof WP_Term ) {
				$cities[ $term->slug ] = $term->name;
			}
		}

		return $cities;
	}

	public function geocoded_address( int $id ): ?string {
		$value = get_post_meta( $id, PropertyMeta::GEOCODED_ADDRESS, true );

		return is_string( $value ) && '' !== $value ? $value : null;
	}

	public function save_coordinates( int $id, Coordinates $coordinates, string $geocoded_address ): void {
		update_post_meta( $id, PropertyMeta::LAT, $coordinates->lat );
		update_post_meta( $id, PropertyMeta::LNG, $coordinates->lng );
		update_post_meta( $id, PropertyMeta::GEOCODED_ADDRESS, $geocoded_address );
	}

	public function save_location( int $id, LocationReport $report ): void {
		// wp_slash(): update_post_meta() unslashes its input, which would corrupt JSON backslashes.
		update_post_meta( $id, PropertyMeta::LOCATION, wp_slash( (string) wp_json_encode( $report->to_array() ) ) );
	}

	public function save_description( int $id, Language $language, string $text ): void {
		update_post_meta( $id, PropertyMeta::DESCRIPTION_PREFIX . $language->value, sanitize_textarea_field( $text ) );
	}

	/**
	 * @return array<string, mixed> Every meta key of a post with its first value: one query, not one per key.
	 */
	private function single_meta( int $post_id ): array {
		$meta = array();

		foreach ( (array) get_post_meta( $post_id ) as $key => $values ) {
			$meta[ (string) $key ] = is_array( $values ) ? ( $values[0] ?? null ) : $values;
		}

		return $meta;
	}

	private function to_property( WP_Post $post ): Property {
		$meta = $this->single_meta( $post->ID );

		$image = get_the_post_thumbnail_url( $post, 'medium_large' );

		return $this->mapper->map(
			id: $post->ID,
			title: get_the_title( $post ),
			url: (string) get_permalink( $post ),
			status: $post->post_status,
			meta: $meta,
			city: $this->first_term_name( $post->ID, Taxonomies::CITY ),
			features: $this->term_names( $post->ID, Taxonomies::FEATURE ),
			image_url: is_string( $image ) && '' !== $image ? $image : null,
		);
	}

	/**
	 * @return list<WP_Post>
	 */
	private function posts( WP_Query $wp_query ): array {
		return array_values( array_filter( $wp_query->posts, static fn ( mixed $post ): bool => $post instanceof WP_Post ) );
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function meta_query( PropertyQuery $query ): array {
		$clauses = array();

		if ( null !== $query->type ) {
			$clauses[] = array(
				'key'   => PropertyMeta::TYPE,
				'value' => $query->type->value,
			);
		}

		if ( null !== $query->purpose ) {
			$clauses[] = array(
				'key'   => PropertyMeta::PURPOSE,
				'value' => $query->purpose->value,
			);
		}

		if ( null !== $query->min_price ) {
			$clauses[] = array(
				'key'     => PropertyMeta::PRICE,
				'value'   => $query->min_price,
				'compare' => '>=',
				'type'    => 'NUMERIC',
			);
		}

		if ( null !== $query->max_price ) {
			$clauses[] = array(
				'key'     => PropertyMeta::PRICE,
				'value'   => $query->max_price,
				'compare' => '<=',
				'type'    => 'NUMERIC',
			);
		}

		if ( null !== $query->min_rooms ) {
			$clauses[] = array(
				'key'     => PropertyMeta::ROOMS,
				'value'   => $query->min_rooms,
				'compare' => '>=',
				'type'    => 'DECIMAL(4,1)',
			);
		}

		return $clauses;
	}

	private function first_term_name( int $post_id, string $taxonomy ): string {
		return $this->term_names( $post_id, $taxonomy )[0] ?? '';
	}

	/**
	 * @return list<string>
	 */
	private function term_names( int $post_id, string $taxonomy ): array {
		$terms = get_the_terms( $post_id, $taxonomy );

		if ( ! is_array( $terms ) ) {
			return array();
		}

		return array_values(
			array_map(
				static fn ( WP_Term $term ): string => $term->name,
				array_filter( $terms, static fn ( mixed $term ): bool => $term instanceof WP_Term )
			)
		);
	}
}
