<?php

defined( 'ABSPATH' ) || exit;

/**
 * Dependencies of index.js (hand-written; a build step would generate this file).
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
	'version'      => '1.0.0',
);
