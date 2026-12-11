<?php
/**
 * Runs when the plugin is DELETED from the Plugins screen.
 *
 * We remove settings, the Agent role and caches. Listings (posts) are kept on
 * purpose: deleting a client's content because a plugin was removed is a
 * decision a human should make. Define NESTSCORE_DELETE_DATA as true in
 * wp-config.php to remove listings as well.
 */

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/src/Support/Autoloader.php';
( new NestScore\Support\Autoloader( 'NestScore', __DIR__ . '/src' ) )->register();

delete_option( NestScore\Support\Settings::OPTION );
( new NestScore\WordPress\Capabilities() )->uninstall();

// Location data an add-on may have stored on OTHER post types (theme listings), and the notice flag.
delete_post_meta_by_key( NestScore\WordPress\PropertyMeta::LOCATION );
delete_metadata( 'user', 0, NestScore\Admin\ConsentNotice::DISMISS_META, '', true );

if ( defined( 'NESTSCORE_DELETE_DATA' ) && true === NESTSCORE_DELETE_DATA ) {
	$nestscore_ids = get_posts(
		array(
			'post_type'   => NestScore\WordPress\PropertyPostType::NAME,
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);

	foreach ( $nestscore_ids as $nestscore_id ) {
		wp_delete_post( (int) $nestscore_id, true );
	}
}
