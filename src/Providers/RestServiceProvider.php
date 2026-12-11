<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Rest\PropertiesController;

defined( 'ABSPATH' ) || exit;

/**
 * Public REST API. Everything here is autowired: no register() needed.
 */
final class RestServiceProvider extends AbstractServiceProvider {

	protected array $hookables = array( PropertiesController::class );
}
