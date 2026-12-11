<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Cli\PropertyCommand;
use NestScore\Container\Container;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Registers `wp nestscore ...` only when running inside WP-CLI.
 */
final class CliServiceProvider extends AbstractServiceProvider {

	public function boot( Container $container ): void {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
			return;
		}

		WP_CLI::add_command( 'nestscore', $container->get( PropertyCommand::class ) );
	}
}
