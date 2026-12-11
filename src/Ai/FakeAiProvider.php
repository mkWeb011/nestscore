<?php

declare(strict_types=1);

namespace NestScore\Ai;

defined( 'ABSPATH' ) || exit;

/**
 * Deterministic "AI" for demo mode, local development and tests.
 * Builds a plain description from the facts in the prompt: free, offline, instant.
 */
final class FakeAiProvider implements AiProvider {

	/** @var list<AiPrompt> Every prompt received (handy for assertions in tests). */
	private array $prompts = array();

	public function is_available(): bool {
		return true;
	}

	public function name(): string {
		return 'demo';
	}

	public function generate_text( AiPrompt $prompt ): string {
		$this->prompts[] = $prompt;

		if ( $prompt->has_file() ) {
			return '[DEMO] Photo of the property';
		}

		preg_match_all( '/^- (.+)$/m', $prompt->user, $matches );
		$facts = array_slice( $matches[1], 0, 6 );

		return '[DEMO] ' . ( array() === $facts ? 'Property description.' : implode( '. ', $facts ) . '.' );
	}

	/** @return list<AiPrompt> */
	public function prompts(): array {
		return $this->prompts;
	}
}
