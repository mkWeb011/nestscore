<?php

declare(strict_types=1);

namespace NestScore\Lifecycle;

use NestScore\Geo\EnrichmentScheduler;
use NestScore\Support\Settings;
use NestScore\WordPress\Capabilities;
use NestScore\WordPress\PropertyPostType;
use NestScore\WordPress\Taxonomies;

defined( 'ABSPATH' ) || exit;

/**
 * Runs once, when the admin clicks "Activate".
 *
 * Static on purpose: register_activation_hook() fires during the activation
 * request BEFORE plugins_loaded, i.e. before our container exists.
 */
final class Activator {

	public static function activate(): void {
		// Rewrite rules are generated from registered post types, so register them first.
		( new PropertyPostType() )->register();
		( new Taxonomies() )->register();

		( new Capabilities() )->install();

		// add_option() does nothing if the option already exists (re-activation keeps settings).
		add_option( Settings::OPTION, ( new Settings() )->to_array() );

		if ( false === wp_next_scheduled( EnrichmentScheduler::DAILY_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', EnrichmentScheduler::DAILY_HOOK );
		}

		// Makes /properties/ URLs work immediately. Expensive: only ever on activation.
		flush_rewrite_rules();
	}
}
