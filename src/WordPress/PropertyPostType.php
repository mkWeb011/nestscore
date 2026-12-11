<?php

declare(strict_types=1);

namespace NestScore\WordPress;

use NestScore\Contracts\HasHooks;
use NestScore\Support\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the "nestscore_property" custom post type.
 */
final class PropertyPostType implements HasHooks {

	public const NAME = 'nestscore_property';

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'init', $this->register( ... ) );
	}

	public function register(): void {
		register_post_type(
			self::NAME,
			array(
				'labels'          => array(
					'name'               => __( 'Properties', 'nestscore' ),
					'singular_name'      => __( 'Property', 'nestscore' ),
					'add_new_item'       => __( 'Add new property', 'nestscore' ),
					'edit_item'          => __( 'Edit property', 'nestscore' ),
					'all_items'          => __( 'All properties', 'nestscore' ),
					'search_items'       => __( 'Search properties', 'nestscore' ),
					'not_found'          => __( 'No properties found.', 'nestscore' ),
					'not_found_in_trash' => __( 'No properties found in Trash.', 'nestscore' ),
					'menu_name'          => __( 'NestScore', 'nestscore' ),
				),
				'public'          => true,
				'has_archive'     => true,
				'rewrite'         => array(
					'slug'       => _x( 'properties', 'URL slug of the listings archive', 'nestscore' ),
					'with_front' => false,
				),
				'menu_icon'       => 'dashicons-building',
				'menu_position'   => 20,
				'show_in_rest'    => true, // Required for the block editor.
				'rest_base'       => 'nestscore-properties',
				'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions' ),
				// Own capabilities ("edit_nestscore_properties" ...) so the Agent role can manage ONLY listings.
				'capability_type' => array( 'nestscore_property', 'nestscore_properties' ),
				'map_meta_cap'    => true,
				// Blocks a new listing starts with.
				'template'        => array(
					array( 'core/paragraph', array( 'placeholder' => __( 'Describe the property, or generate a description with AI from the sidebar…', 'nestscore' ) ) ),
					array( 'nestscore/location-score' ),
					array( 'nestscore/property-map', array( 'mode' => 'current' ) ),
				),
			)
		);
	}
}
