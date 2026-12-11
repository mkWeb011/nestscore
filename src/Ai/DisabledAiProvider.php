<?php

declare(strict_types=1);

namespace NestScore\Ai;

defined( 'ABSPATH' ) || exit;

/**
 * Null Object pattern: "AI is off" is an object with the same interface,
 * so callers never need `if ($provider !== null)` checks.
 */
final class DisabledAiProvider implements AiProvider {

	public function is_available(): bool {
		return false;
	}

	public function name(): string {
		return 'off';
	}

	public function generate_text( AiPrompt $prompt ): string {
		throw AiException::unavailable();
	}
}
