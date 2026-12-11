<?php

declare(strict_types=1);

namespace NestScore\Ai;

use Throwable;

defined( 'ABSPATH' ) || exit;

/**
 * Adapter for the WordPress 7.0 AI Client (wp_ai_client_prompt()).
 *
 * Core ships no AI vendor and no API keys: the site owner connects a provider
 * (e.g. the "AI Provider for Ollama" plugin, or Gemini/Claude/OpenAI keys in
 * Settings > Connectors). We only build the prompt and read the text back.
 */
final class WpAiClientProvider implements AiProvider {

	public function is_available(): bool {
		return function_exists( 'wp_ai_client_prompt' );
	}

	public function name(): string {
		return 'wp-ai-client';
	}

	public function generate_text( AiPrompt $prompt ): string {
		if ( ! $this->is_available() ) {
			throw AiException::unavailable();
		}

		try {
			$builder = wp_ai_client_prompt( $prompt->user );

			if ( '' !== $prompt->system ) {
				$builder = $builder->using_system_instruction( $prompt->system );
			}

			if ( $prompt->has_file() ) {
				$builder = $builder->with_file( (string) $prompt->file_path, (string) $prompt->mime_type );
			}

			$result = $builder->generate_text();
		} catch ( Throwable $error ) {
			throw AiException::provider_error( esc_html( $error->getMessage() ) );
		}

		if ( is_wp_error( $result ) ) {
			throw AiException::provider_error( esc_html( $result->get_error_message() ) );
		}

		if ( ! is_string( $result ) || '' === trim( $result ) ) {
			throw AiException::empty_response();
		}

		return $result;
	}
}
