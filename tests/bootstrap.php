<?php
/**
 * PHPUnit bootstrap for UNIT tests: no WordPress is loaded.
 *
 * Our domain classes are pure PHP, so they run without WordPress. The few WP
 * functions they touch (__(), esc_html() ...) get tiny stand-ins in stubs.php.
 * Integration tests against a real WordPress run in CI via wp-env.
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/' );

$nestscore_composer = dirname( __DIR__ ) . '/vendor/autoload.php';

if ( is_readable( $nestscore_composer ) ) {
	require_once $nestscore_composer;
} else {
	require_once dirname( __DIR__ ) . '/src/Support/Autoloader.php';
	( new NestScore\Support\Autoloader( 'NestScore', dirname( __DIR__ ) . '/src' ) )->register();
	( new NestScore\Support\Autoloader( 'NestScore\\Tests', __DIR__ ) )->register();
}

require_once __DIR__ . '/stubs.php';
