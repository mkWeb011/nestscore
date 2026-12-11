<?php

declare(strict_types=1);

namespace NestScore\Lifecycle;

use NestScore\Geo\EnrichmentScheduler;

defined( 'ABSPATH' ) || exit;

/**
 * Deactivation = "pause": stop background work, keep all data.
 * Deleting data belongs in uninstall.php.
 */
final class Deactivator {

	public static function deactivate(): void {
		wp_clear_scheduled_hook( EnrichmentScheduler::DAILY_HOOK );
		wp_unschedule_hook( EnrichmentScheduler::SINGLE_HOOK );

		flush_rewrite_rules();
	}
}
