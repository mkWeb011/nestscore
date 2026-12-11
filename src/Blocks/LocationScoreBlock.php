<?php

declare(strict_types=1);

namespace NestScore\Blocks;

use NestScore\Domain\Amenity;
use NestScore\Domain\LocationScore;
use NestScore\Domain\PropertyRepository;
use NestScore\Geo\ScoreProfiles;
use NestScore\Support\View;

defined( 'ABSPATH' ) || exit;

/**
 * Block "nestscore/location-score": total, grade and the nearest place of
 * every category with its walking time.
 *
 * Category scores do not depend on the profile (a school is 6 minutes away for
 * everyone); only the weights do. So every profile's total is computed here on
 * the server and the switcher in view.js only swaps numbers: no extra request.
 */
final class LocationScoreBlock implements DynamicBlock {

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly ScoreProfiles $profiles,
		private readonly View $view,
	) {}

	public function render( array $attributes, string $content = '', mixed $block = null ): string {
		$post_id = self::current_post_id( $block );

		return 0 === $post_id ? '' : $this->render_for( $post_id, $attributes );
	}

	/**
	 * Also used by the [nestscore_score] shortcode and by add-ons that print the
	 * box under a theme's listing.
	 *
	 * @param array<string, mixed> $attributes
	 */
	public function render_for( int $post_id, array $attributes = array() ): string {
		$property = $this->properties->find( $post_id );

		if ( null === $property ) {
			return '';
		}

		// No data yet: a hint for editors only, nothing for visitors.
		if ( null === $property->location ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return '';
			}

			return sprintf(
				'<div class="nestscore-score nestscore-score--empty"><p class="nestscore-score__empty">%s</p></div>',
				esc_html__( 'The location score is not calculated yet. Save the listing with an address, or use "Refresh location & score" in the sidebar.', 'nestscore' )
			);
		}

		$report  = $property->location;
		$scores  = $this->profiles->score_all( $report );
		$profile = (string) ( $attributes['profile'] ?? '' );
		$current = $scores[ $profile ] ?? reset( $scores );

		if ( ! $current instanceof LocationScore ) {
			return '';
		}

		$rows = array();

		foreach ( Amenity::cases() as $amenity ) {
			$nearest = $report->nearest( $amenity );
			$rows[]  = array(
				'amenity' => $amenity->value,
				'label'   => $amenity->label(),
				'color'   => $amenity->color(),
				'score'   => $current->category( $amenity ),
				'place'   => $nearest?->display_name(),
				'minutes' => $nearest?->rounded_minutes(),
				'count'   => $report->count_for( $amenity ),
			);
		}

		// Strongest categories first: the visitor sees "what is great here" before "what is missing".
		usort( $rows, static fn ( array $a, array $b ): int => $b['score'] <=> $a['score'] );

		$switcher = (bool) ( $attributes['allowProfileSwitch'] ?? true ) && count( $scores ) > 1;

		return $this->view->render(
			'location-score',
			array(
				'wrapper_attributes' => self::wrapper( 'nestscore-score nestscore-score--' . strtolower( $current->grade() ) ),
				'score'              => $current,
				'radius'             => $report->radius,
				'estimated'          => $report->is_estimated(),
				'rows'               => $rows,
				'show_details'       => (bool) ( $attributes['showDetails'] ?? true ),
				'switcher'           => $switcher,
				'profiles_json'      => $switcher ? (string) wp_json_encode( $this->profiles_for_js( $scores ) ) : '',
			)
		);
	}

	/**
	 * @param array<string, LocationScore> $scores
	 * @return array<string, array{label: string, total: int, grade: string, key: list<string>}>
	 */
	private function profiles_for_js( array $scores ): array {
		$data = array();

		foreach ( $scores as $slug => $score ) {
			$total_weight = $score->profile->total_weight();
			$key          = array();

			// "Key" categories: those carrying at least 15% of this profile's weight.
			foreach ( $score->profile->weights as $amenity => $weight ) {
				if ( $weight / $total_weight >= 0.15 ) {
					$key[] = $amenity;
				}
			}

			$data[ $slug ] = array(
				'label' => $score->profile->label,
				'total' => $score->total,
				'grade' => $score->grade(),
				'key'   => $key,
			);
		}

		return $data;
	}

	/**
	 * Block wrapper attributes (alignment, spacing...) inside a block; a plain
	 * class attribute when rendered by a shortcode, where core returns ''.
	 */
	public static function wrapper( string $classes ): string {
		$attributes = get_block_wrapper_attributes( array( 'class' => $classes ) );

		return '' !== $attributes ? $attributes : 'class="' . esc_attr( $classes ) . '"';
	}

	public static function current_post_id( mixed $block ): int {
		$context_id = is_object( $block ) && isset( $block->context['postId'] ) ? (int) $block->context['postId'] : 0;

		return $context_id > 0 ? $context_id : (int) get_the_ID();
	}
}
