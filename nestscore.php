<?php
/**
 * Plugin Name:       NestScore
 * Description:       Location score (0–100), nearest schools, transport, shops and doctors with walking times, and maps for property listings. OpenStreetMap data, optional AI descriptions.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            Marko Kostic
 * Author URI:        https://mkweb-dev.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nestscore
 *
 * @package NestScore
 */

declare(strict_types=1);

namespace NestScore;

use NestScore\Lifecycle\Activator;
use NestScore\Lifecycle\Deactivator;
use NestScore\Support\Autoloader;

defined( 'ABSPATH' ) || exit;

const VERSION     = '1.0.0';
const PLUGIN_FILE = __FILE__;

// 1) Autoloading: Composer when available, our own PSR-4 loader as a fallback.
if ( is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
} else {
	require_once __DIR__ . '/src/Support/Autoloader.php';
	( new Autoloader( __NAMESPACE__, __DIR__ . '/src' ) )->register();
}

// 2) Lifecycle hooks must be registered at file load time, before plugins_loaded.
register_activation_hook( __FILE__, array( Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Deactivator::class, 'deactivate' ) );

// 3) Boot the application once WordPress has loaded every plugin.
add_action(
	'plugins_loaded',
	static function (): void {
		Plugin::create( PLUGIN_FILE, VERSION )->boot();
	}
);
