<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Admin\AdminColumns;
use NestScore\Admin\ConsentNotice;
use NestScore\Admin\SettingsPage;
use NestScore\Container\Container;

defined( 'ABSPATH' ) || exit;

/**
 * wp-admin only. The is_admin() check means front-end requests never even
 * build these objects (lazy by design).
 */
final class AdminServiceProvider extends AbstractServiceProvider {

	protected array $hookables = array(
		SettingsPage::class,
		AdminColumns::class,
		ConsentNotice::class,
	);

	public function boot( Container $container ): void {
		if ( ! is_admin() ) {
			return;
		}

		parent::boot( $container );
	}
}
