<?php

declare(strict_types=1);

namespace NestScore\WordPress;

use NestScore\Contracts\HasHooks;
use NestScore\Support\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * nestscore_city    - hierarchical (City > Neighborhood), used for filtering
 * nestscore_feature - tag-like (Parking, Elevator, Terrace ...)
 */
final class Taxonomies implements HasHooks {

	public const CITY    = 'nestscore_city';
	public const FEATURE = 'nestscore_feature';

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'init', $this->register( ... ) );
	}

	public function register(): void {
		// Agents need to assign terms without the generic "edit_posts" capability.
		$capabilities = array(
			'manage_terms' => 'edit_nestscore_properties',
			'edit_terms'   => 'edit_nestscore_properties',
			'delete_terms' => 'manage_categories',
			'assign_terms' => 'edit_nestscore_properties',
		);

		register_taxonomy(
			self::CITY,
			PropertyPostType::NAME,
			array(
				'labels'            => array(
					'name'          => __( 'Cities', 'nestscore' ),
					'singular_name' => __( 'City', 'nestscore' ),
					'add_new_item'  => __( 'Add new city', 'nestscore' ),
				),
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'grad' ),
				'capabilities'      => $capabilities,
			)
		);

		register_taxonomy(
			self::FEATURE,
			PropertyPostType::NAME,
			array(
				'labels'       => array(
					'name'          => __( 'Features', 'nestscore' ),
					'singular_name' => __( 'Feature', 'nestscore' ),
					'add_new_item'  => __( 'Add new feature', 'nestscore' ),
				),
				'hierarchical' => false,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'karakteristika' ),
				'capabilities' => $capabilities,
			)
		);
	}
}
