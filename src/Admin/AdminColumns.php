<?php

declare(strict_types=1);

namespace NestScore\Admin;

use NestScore\Contracts\HasHooks;
use NestScore\Domain\LocationReport;
use NestScore\Domain\PropertyRepository;
use NestScore\Geo\ScoreProfiles;
use NestScore\Support\Formatter;
use NestScore\Support\Hooks;
use NestScore\WordPress\PropertyMeta;
use NestScore\WordPress\PropertyPostType;
use WP_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Extra columns (Price, m², Score) in the admin list, with sorting by price.
 */
final class AdminColumns implements HasHooks {

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly ScoreProfiles $profiles,
	) {}

	public function hooks( Hooks $hooks ): void {
		$type = PropertyPostType::NAME;

		$hooks->filter( "manage_{$type}_posts_columns", $this->columns( ... ) );
		$hooks->action( "manage_{$type}_posts_custom_column", $this->render_column( ... ), 10, 2 );
		$hooks->filter( "manage_edit-{$type}_sortable_columns", $this->sortable( ... ) );
		$hooks->action( 'pre_get_posts', $this->sort_by_price( ... ) );
	}

	/**
	 * @param array<string, string> $columns
	 * @return array<string, string>
	 */
	public function columns( mixed $columns ): array {
		$columns = is_array( $columns ) ? $columns : array();
		$date    = $columns['date'] ?? null;
		unset( $columns['date'] );

		$columns['nestscore_price'] = __( 'Price', 'nestscore' );
		$columns['nestscore_area']  = __( 'Area', 'nestscore' );
		$columns['nestscore_score'] = __( 'Score', 'nestscore' );

		if ( null !== $date ) {
			$columns['date'] = $date; // Keep "Date" as the last column.
		}

		return $columns;
	}

	public function render_column( mixed $column, mixed $post_id ): void {
		$property = $this->properties->find( (int) $post_id );

		if ( null === $property ) {
			return;
		}

		$output = match ( (string) $column ) {
			'nestscore_price' => Formatter::price( $property->price ),
			'nestscore_area'  => Formatter::area( $property->area ),
			'nestscore_score' => $this->score_label( $property->location ),
			default           => null,
		};

		if ( null !== $output ) {
			echo esc_html( $output );
		}
	}

	/**
	 * @param array<string, string> $columns
	 * @return array<string, string>
	 */
	private function score_label( ?LocationReport $report ): string {
		if ( null === $report ) {
			return '—';
		}

		$score = $this->profiles->score( $report );

		return sprintf( '%d (%s)', $score->total, $score->grade() );
	}

	public function sortable( mixed $columns ): array {
		$columns                    = is_array( $columns ) ? $columns : array();
		$columns['nestscore_price'] = 'nestscore_price';

		return $columns;
	}

	public function sort_by_price( mixed $query ): void {
		if ( ! $query instanceof WP_Query || ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( 'nestscore_price' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', PropertyMeta::PRICE ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$query->set( 'orderby', 'meta_value_num' );
		}
	}
}
