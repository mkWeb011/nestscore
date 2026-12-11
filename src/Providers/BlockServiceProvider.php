<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Blocks\BlockRegistrar;
use NestScore\Blocks\EditorAssets;
use NestScore\Blocks\Shortcodes;

defined( 'ABSPATH' ) || exit;

/**
 * Gutenberg: three dynamic blocks + the editor sidebar.
 */
final class BlockServiceProvider extends AbstractServiceProvider {

	protected array $hookables = array(
		BlockRegistrar::class,
		EditorAssets::class,
		Shortcodes::class,
	);
}
