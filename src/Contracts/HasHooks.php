<?php

declare(strict_types=1);

namespace NestScore\Contracts;

use NestScore\Support\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * A service that subscribes itself to WordPress actions/filters.
 *
 * The constructor only stores dependencies; hooking happens here, explicitly.
 * Never call add_action() inside a constructor: creating an object must not have side effects.
 */
interface HasHooks {

	public function hooks( Hooks $hooks ): void;
}
