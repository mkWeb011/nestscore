<?php

declare(strict_types=1);

namespace NestScore\Providers;

use NestScore\Ai\AiController;
use NestScore\Ai\AiProvider;
use NestScore\Ai\DisabledAiProvider;
use NestScore\Ai\FakeAiProvider;
use NestScore\Ai\PropertyAbilities;
use NestScore\Ai\WpAiClientProvider;
use NestScore\Container\Container;
use NestScore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Picks the AI strategy from settings. The ONLY place that knows which
 * implementation is used; everything else depends on AiProvider.
 */
final class AiServiceProvider extends AbstractServiceProvider {

	protected array $hookables = array(
		AiController::class,
		PropertyAbilities::class,
	);

	public function register( Container $container ): void {
		$container->singleton(
			AiProvider::class,
			static fn ( Container $c ): AiProvider => match ( $c->get( Settings::class )->ai_mode ) {
				Settings::AI_MODE_DEMO => new FakeAiProvider(),
				Settings::AI_MODE_OFF  => new DisabledAiProvider(),
				default                => new WpAiClientProvider(),
			}
		);
	}
}
