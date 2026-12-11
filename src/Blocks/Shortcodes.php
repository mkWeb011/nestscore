<?php

declare(strict_types=1);

namespace NestScore\Blocks;

use NestScore\Contracts\HasHooks;
use NestScore\Support\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes for page builders and classic themes that do not use blocks:
 *
 *   [nestscore_score]                  score of the current listing
 *   [nestscore_score id="42"]          score of listing 42 (any supported post type)
 *   [nestscore_map]                    map of the current listing with nearby places
 *   [nestscore_map mode="all" height="500"]
 *
 * They reuse the block renderers: one implementation, two entry points (DRY).
 * Block assets are enqueued manually because no block is on the page.
 */
final class Shortcodes implements HasHooks {

	public function __construct(
		private readonly LocationScoreBlock $score_block,
		private readonly PropertyMapBlock $map_block,
	) {}

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'init', $this->register( ... ), 20 ); // After blocks registered their assets.
	}

	public function register(): void {
		add_shortcode( 'nestscore_score', $this->score( ... ) );
		add_shortcode( 'nestscore_map', $this->map( ... ) );
	}

	public function score( mixed $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'      => 0,
				'details' => 'yes',
				'profile' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'nestscore_score'
		);

		$this->enqueue_block_assets( 'nestscore/location-score' );

		return $this->score_block->render_for(
			$this->post_id( $atts['id'] ),
			array(
				'showDetails' => 'no' !== $atts['details'],
				'profile'     => sanitize_key( (string) $atts['profile'] ),
			)
		);
	}

	public function map( mixed $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'     => 0,
				'mode'   => 'current',
				'height' => 380,
				'nearby' => 'yes',
			),
			is_array( $atts ) ? $atts : array(),
			'nestscore_map'
		);

		$this->enqueue_block_assets( 'nestscore/property-map' );

		return $this->map_block->render_for(
			'all' === $atts['mode'] ? 0 : $this->post_id( $atts['id'] ),
			array(
				'height'     => (int) $atts['height'],
				'showNearby' => 'no' !== $atts['nearby'],
			)
		);
	}

	private function post_id( mixed $id ): int {
		$id = absint( $id );

		return $id > 0 ? $id : (int) get_the_ID();
	}

	/** Enqueue the style and view script that block.json declared for this block. */
	private function enqueue_block_assets( string $block_name ): void {
		$type = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );

		if ( null === $type ) {
			return;
		}

		foreach ( $type->style_handles as $handle ) {
			wp_enqueue_style( $handle );
		}

		foreach ( $type->view_script_handles as $handle ) {
			wp_enqueue_script( $handle );
		}
	}
}
