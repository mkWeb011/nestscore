<?php

declare(strict_types=1);

namespace NestScore\Support;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Renders PHP templates from /templates into a string.
 *
 * Templates receive ONE array, $vars. No extract(), no globals:
 * you can always see where a template's data comes from.
 */
final class View {

	public function __construct( private readonly PluginContext $context ) {}

	/**
	 * @param array<string, mixed> $vars
	 */
	public function render( string $template, array $vars = array() ): string {
		ob_start();

		try {
			$this->display( $template, $vars );
		} catch ( \Throwable $error ) {
			ob_end_clean();
			throw $error;
		}

		return (string) ob_get_clean();
	}

	/**
	 * Prints a template directly. The template escapes every value itself (escape late).
	 *
	 * @param array<string, mixed> $vars
	 */
	public function display( string $template, array $vars = array() ): void {
		$file = $this->context->path( 'templates/' . $template . '.php' );

		if ( ! is_file( $file ) ) {
			throw new InvalidArgumentException( sprintf( 'Template "%s" not found.', esc_html( $template ) ) );
		}

		( static function ( string $nestscore_template_file, array $vars ): void {
			require $nestscore_template_file;
		} )( $file, $vars );
	}
}
