<?php

declare(strict_types=1);

namespace NestScore\WordPress;

use WP_Role;

defined( 'ABSPATH' ) || exit;

/**
 * The "Real Estate Agent" role and the custom capabilities of nestscore_property.
 *
 * Because the post type uses capability_type ['nestscore_property', 'nestscore_properties'],
 * WordPress checks e.g. "edit_nestscore_properties" instead of "edit_posts".
 * Roles live in the database (wp_options), so they are created on activation,
 * not on every request.
 */
final class Capabilities {

	public const AGENT_ROLE = 'nestscore_agent';

	/** Capabilities every agent gets: manage OWN listings only. */
	private const AGENT_CAPS = array(
		'edit_nestscore_properties',
		'edit_published_nestscore_properties',
		'publish_nestscore_properties',
		'delete_nestscore_properties',
		'delete_published_nestscore_properties',
		'read_private_nestscore_properties',
	);

	/** Extra capabilities for editors and admins: manage EVERYONE's listings. */
	private const MANAGER_CAPS = array(
		'edit_others_nestscore_properties',
		'delete_others_nestscore_properties',
		'edit_private_nestscore_properties',
		'delete_private_nestscore_properties',
	);

	public function install(): void {
		$agent = get_role( self::AGENT_ROLE )
			?? add_role(
				self::AGENT_ROLE,
				__( 'Real Estate Agent', 'nestscore' ),
				array(
					'read'         => true,
					'upload_files' => true,
				)
			);

		if ( $agent instanceof WP_Role ) {
			foreach ( self::AGENT_CAPS as $cap ) {
				$agent->add_cap( $cap );
			}
		}

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );

			if ( ! $role instanceof WP_Role ) {
				continue;
			}

			foreach ( array_merge( self::AGENT_CAPS, self::MANAGER_CAPS ) as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	public function uninstall(): void {
		remove_role( self::AGENT_ROLE );

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );

			if ( ! $role instanceof WP_Role ) {
				continue;
			}

			foreach ( array_merge( self::AGENT_CAPS, self::MANAGER_CAPS ) as $cap ) {
				$role->remove_cap( $cap );
			}
		}
	}
}
