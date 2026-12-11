<?php

defined( 'ABSPATH' ) || exit;

/**
 * view.js needs our map engine. "nestscore-map" is registered in
 * BlockRegistrar::register_assets(), so WordPress prints map.js BEFORE view.js.
 *
 * @package NestScore
 */

return array(
	'dependencies' => array( 'nestscore-map' ),
	'version'      => '1.0.0',
);
