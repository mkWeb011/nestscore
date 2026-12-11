<?php

declare(strict_types=1);

namespace NestScore\Ai;

use NestScore\Domain\Language;
use NestScore\Domain\Property;

defined( 'ABSPATH' ) || exit;

/**
 * Use case: "write a listing description / alt text".
 * Depends on the AiProvider INTERFACE (Dependency Inversion), so switching from
 * Ollama to Gemini is a settings change, not a code change.
 */
final class ListingWriter {

	private const ALT_TEXT_MAX = 125;

	public function __construct(
		private readonly AiProvider $ai,
		private readonly ListingPromptBuilder $prompts,
	) {}

	public function is_available(): bool {
		return $this->ai->is_available();
	}

	public function provider_name(): string {
		return $this->ai->name();
	}

	public function write_description( Property $property, Language $language ): string {
		if ( ! $this->ai->is_available() ) {
			throw AiException::unavailable();
		}

		return $this->clean( $this->ai->generate_text( $this->prompts->build( $property, $language ) ) );
	}

	public function write_alt_text( Property $property, Language $language, string $file_path, string $mime_type ): string {
		if ( ! $this->ai->is_available() ) {
			throw AiException::unavailable();
		}

		$text = $this->ai->generate_text( $this->prompts->build_alt_text( $property, $language, $file_path, $mime_type ) );
		$text = trim( (string) preg_replace( '/\s+/', ' ', $this->clean( $text ) ) );

		return mb_strlen( $text ) > self::ALT_TEXT_MAX ? rtrim( mb_substr( $text, 0, self::ALT_TEXT_MAX - 1 ) ) . '…' : $text;
	}

	/**
	 * Models sometimes ignore "no markdown". Never trust model output format.
	 */
	private function clean( string $text ): string {
		$text = (string) preg_replace( '/^\s{0,3}#{1,6}\s*/m', '', $text );   // Headings.
		$text = (string) preg_replace( '/(\*\*|__)(.+?)\1/s', '$2', $text ); // Bold.
		$text = (string) preg_replace( "/\n{3,}/", "\n\n", $text );         // Extra blank lines.
		$text = trim( $text, " \t\n\r\"" );

		if ( '' === $text ) {
			throw AiException::empty_response();
		}

		return $text;
	}
}
