<?php

declare(strict_types=1);

namespace NestScore\Blocks;

defined( 'ABSPATH' ) || exit;

/**
 * A server-rendered ("dynamic") block. Its save() in JS returns null, so the
 * database stores only <!-- wp:nestscore/x {"attr":1} /-->, and the HTML
 * is produced fresh by PHP on every page view (always current data).
 */
interface DynamicBlock {

	/**
	 * @param array<string, mixed> $attributes
	 * @param string               $content    Inner blocks HTML (unused by our blocks).
	 * @param mixed                $block      WP_Block instance (context: postId ...).
	 */
	public function render( array $attributes, string $content = '', mixed $block = null ): string;
}
