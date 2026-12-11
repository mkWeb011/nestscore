<?php
/**
 * Minimal stand-ins for the WordPress functions used by pure classes and templates.
 * Each one mimics the real behaviour closely enough for unit tests.
 */

declare(strict_types=1);

// phpcs:disable

if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}
}

if ( ! function_exists( '_n' ) ) {
	function _n( string $single, string $plural, int $number, string $domain = 'default' ): string {
		return 1 === $number ? $single : $plural;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( string $url ): string {
		return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( string $text, string $domain = 'default' ): string {
		return esc_html( $text );
	}
}

if ( ! function_exists( 'esc_html_e' ) ) {
	function esc_html_e( string $text, string $domain = 'default' ): void {
		echo esc_html( $text );
	}
}

if ( ! function_exists( 'esc_attr_e' ) ) {
	function esc_attr_e( string $text, string $domain = 'default' ): void {
		echo esc_attr( $text );
	}
}

if ( ! function_exists( 'plugin_dir_path' ) ) {
	function plugin_dir_path( string $file ): string {
		return rtrim( dirname( $file ), '/' ) . '/';
	}
}

if ( ! function_exists( 'plugin_dir_url' ) ) {
	function plugin_dir_url( string $file ): string {
		return 'https://example.test/wp-content/plugins/' . basename( dirname( $file ) ) . '/';
	}
}

if ( ! function_exists( 'plugin_basename' ) ) {
	function plugin_basename( string $file ): string {
		return basename( dirname( $file ) ) . '/' . basename( $file );
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( mixed $data, int $flags = 0 ): string|false {
		return json_encode( $data, $flags );
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * Tiny filter registry: tests register callbacks with add_filter() and reset with nestscore_test_reset_filters().
	 */
	function apply_filters( string $hook, mixed $value, mixed ...$args ): mixed {
		foreach ( $GLOBALS['nestscore_test_filters'][ $hook ] ?? array() as $callback ) {
			$value = $callback( $value, ...$args );
		}

		return $value;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		$GLOBALS['nestscore_test_filters'][ $hook ][] = $callback;

		return true;
	}
}

if ( ! function_exists( 'nestscore_test_reset_filters' ) ) {
	function nestscore_test_reset_filters(): void {
		$GLOBALS['nestscore_test_filters'] = array();
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( string $text ): string {
		return trim( strip_tags( $text ) );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( string $key ): string {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ) ?? '';
	}
}

if ( ! function_exists( 'do_action' ) ) {
	function do_action( string $hook, mixed ...$args ): void {
		foreach ( $GLOBALS['nestscore_test_actions'][ $hook ] ?? array() as $callback ) {
			$callback( ...$args );
		}
	}
}

// Minimal kses stand-ins: real filtering is WordPress core's job; tests only check our markup survives.
if ( ! function_exists( 'wp_kses_allowed_html' ) ) {
	function wp_kses_allowed_html( string $context = '' ): array {
		return array(
			'a'      => array( 'href' => true, 'class' => true ),
			'img'    => array( 'src' => true, 'alt' => true ),
			'button' => array( 'disabled' => true ),
		);
	}
}

if ( ! function_exists( 'wp_kses' ) ) {
	function wp_kses( string $content, array $allowed ): string {
		return (string) preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $content );
	}
}

if ( ! function_exists( 'wp_kses_data' ) ) {
	function wp_kses_data( string $content ): string {
		return wp_kses( $content, array() );
	}
}
