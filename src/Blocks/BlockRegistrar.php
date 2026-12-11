<?php

declare(strict_types=1);

namespace NestScore\Blocks;

use NestScore\Contracts\HasHooks;
use NestScore\Support\Hooks;
use NestScore\Support\PluginContext;

defined( 'ABSPATH' ) || exit;

/**
 * Registers our blocks from their block.json files.
 *
 * block.json describes the block (name, attributes, scripts, styles).
 * render_callback connects it to a PHP object from the container, so dynamic
 * blocks get their dependencies injected instead of reaching for globals.
 */
final class BlockRegistrar implements HasHooks {

	public const CATEGORY = 'nestscore';

	public function __construct(
		private readonly PluginContext $context,
		private readonly PropertySearchBlock $search_block,
		private readonly LocationScoreBlock $score_block,
		private readonly PropertyMapBlock $map_block,
	) {}

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'init', $this->register_assets( ... ), 5 ); // Before blocks: they depend on these handles.
		$hooks->action( 'init', $this->register_blocks( ... ) );
		$hooks->filter( 'block_categories_all', $this->add_category( ... ), 10, 1 );
	}

	/**
	 * Our own map engine, shipped inside the plugin (WordPress.org guideline 8:
	 * no third-party CDNs for code). Registered, not enqueued: a page pays for
	 * it only when a map block is actually rendered.
	 */
	public function register_assets(): void {
		wp_register_script(
			'nestscore-map',
			$this->context->url( 'assets/js/map.js' ),
			array(),
			$this->context->version,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_style( 'nestscore-map', $this->context->url( 'assets/css/map.css' ), array(), $this->context->version );
	}

	public function register_blocks(): void {
		$blocks = array(
			'property-search'    => $this->search_block,
			'location-score' => $this->score_block,
			'property-map'       => $this->map_block,
		);

		foreach ( $blocks as $folder => $renderer ) {
			register_block_type(
				$this->context->path( 'blocks/' . $folder ),
				array( 'render_callback' => $renderer->render( ... ) )
			);
		}
	}

	/**
	 * @param array<int, array<string, mixed>> $categories
	 * @return array<int, array<string, mixed>>
	 */
	public function add_category( mixed $categories ): array {
		$categories = is_array( $categories ) ? $categories : array();

		array_unshift(
			$categories,
			array(
				'slug'  => self::CATEGORY,
				'title' => __( 'NestScore', 'nestscore' ),
				'icon'  => 'building',
			)
		);

		return $categories;
	}
}
