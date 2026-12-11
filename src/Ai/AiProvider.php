<?php

declare(strict_types=1);

namespace NestScore\Ai;

defined( 'ABSPATH' ) || exit;

/**
 * Strategy pattern: the plugin talks to "an AI", never to a specific vendor.
 *
 * Implementations: WpAiClientProvider (WordPress 7.0 AI Client: Ollama, Gemini,
 * Claude, OpenAI ... configured in Settings > Connectors), FakeAiProvider (demo
 * and tests, free and offline) and DisabledAiProvider.
 * Laravel equivalent: the driver/manager pattern used by Mail, Cache and Queue.
 */
interface AiProvider {

	public function is_available(): bool;

	/**
	 * @throws AiException When the call fails or returns nothing usable.
	 */
	public function generate_text( AiPrompt $prompt ): string;

	/** Short machine name for logs and the admin screen. */
	public function name(): string;
}
