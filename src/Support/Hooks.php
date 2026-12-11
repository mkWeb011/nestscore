<?php

declare(strict_types=1);

namespace NestScore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Thin object wrapper around the WordPress hook system (Observer pattern).
 *
 * Services receive this object instead of calling add_action() directly, so
 * every hook registration goes through one place we control and can test.
 */
final class Hooks {

	public function action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		add_action( $hook, $callback, $priority, $accepted_args );
	}

	public function filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): void {
		add_filter( $hook, $callback, $priority, $accepted_args );
	}
}
