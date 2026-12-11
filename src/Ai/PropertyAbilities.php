<?php

declare(strict_types=1);

namespace NestScore\Ai;

use NestScore\Contracts\HasHooks;
use NestScore\Domain\ListingPurpose;
use NestScore\Domain\PropertyQuery;
use NestScore\Domain\PropertyRepository;
use NestScore\Domain\PropertyType;
use NestScore\Rest\PropertyTransformer;
use NestScore\Support\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * Abilities API (WordPress 6.9+): describes what this site CAN DO in a
 * machine-readable way. With the MCP Adapter plugin, AI agents (Claude, Cursor,
 * ChatGPT) discover "nestscore/search-properties" and can answer:
 * "Find me an apartment under 100,000 € near a school in Novi Sad."
 *
 * AI Client = WordPress CALLS an AI. Abilities = an AI CALLS WordPress.
 */
final class PropertyAbilities implements HasHooks {

	public const CATEGORY = 'nestscore-real-estate';

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly PropertyTransformer $transformer,
	) {}

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'wp_abilities_api_categories_init', $this->register_category( ... ) );
		$hooks->action( 'wp_abilities_api_init', $this->register_abilities( ... ) );
	}

	public function register_category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Real estate', 'nestscore' ),
				'description' => __( 'Search and read property listings.', 'nestscore' ),
			)
		);
	}

	public function register_abilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return; // WordPress older than 6.9: the feature simply doesn't exist.
		}

		wp_register_ability(
			'nestscore/search-properties',
			array(
				'label'               => __( 'Search properties', 'nestscore' ),
				'description'         => __( 'Finds published property listings by city, type, purpose, maximum price and minimum rooms. Returns price, area, rooms, a 0-100 location score and walking minutes to the nearest school, transport stop, shop, doctor and park.', 'nestscore' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'city'      => array(
							'type'        => 'string',
							'description' => 'City slug, e.g. "novi-sad".',
						),
						'type'      => array(
							'type' => 'string',
							'enum' => PropertyType::values(),
						),
						'purpose'   => array(
							'type' => 'string',
							'enum' => ListingPurpose::values(),
						),
						'max_price' => array(
							'type'    => 'integer',
							'minimum' => 0,
						),
						'min_rooms' => array(
							'type'    => 'number',
							'minimum' => 0,
						),
						'limit'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 20,
							'default' => 5,
						),
					),
					'additionalProperties' => false,
				),
				'output_schema'       => array(
					'type'       => 'object',
					'properties' => array(
						'total' => array( 'type' => 'integer' ),
						'items' => array(
							'type'  => 'array',
							'items' => array( 'type' => 'object' ),
						),
					),
				),
				'execute_callback'    => $this->search( ... ),
				'permission_callback' => '__return_true', // Public data. A write ability would check current_user_can().
				'meta'                => array(
					'show_in_rest' => true,
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			)
		);
	}

	/**
	 * @return array{total: int, items: list<array<string, mixed>>}
	 */
	public function search( mixed $input = null ): array {
		$input = is_array( $input ) ? $input : array();

		$query = PropertyQuery::from_array(
			array(
				'city'      => $input['city'] ?? null,
				'type'      => $input['type'] ?? null,
				'purpose'   => $input['purpose'] ?? null,
				'max_price' => $input['max_price'] ?? null,
				'min_rooms' => $input['min_rooms'] ?? null,
				'per_page'  => min( 20, max( 1, (int) ( $input['limit'] ?? 5 ) ) ),
			)
		);

		$result = $this->properties->search( $query );

		return array(
			'total' => $result->total,
			'items' => array_map( $this->transformer->to_summary( ... ), $result->items ),
		);
	}
}
