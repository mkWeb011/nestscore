<?php

declare(strict_types=1);

namespace NestScore\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use NestScore\Ai\AiException;
use NestScore\Ai\AiPrompt;
use NestScore\Ai\AiProvider;
use NestScore\Ai\DisabledAiProvider;
use NestScore\Ai\FakeAiProvider;
use NestScore\Ai\ListingPromptBuilder;
use NestScore\Ai\ListingWriter;
use NestScore\Domain\Language;
use NestScore\Tests\Fakes\PropertyFactory;

final class AiTest extends TestCase {

	public function test_prompt_contains_facts_language_and_no_invention_rule(): void {
		$report   = \NestScore\Tests\Fakes\ReportFactory::make( array( 'school' => 4.2, 'transit' => 2, 'park' => 7 ) );
		$property = PropertyFactory::make( location: $report );

		$prompt = ( new ListingPromptBuilder() )->build( $property, Language::German );

		$this->assertStringContainsString( 'Write in German.', $prompt->system );
		$this->assertStringContainsString( 'Never invent', $prompt->system );
		$this->assertStringContainsString( '- Price: 185.000 €', $prompt->user );
		$this->assertStringContainsString( '- Area: 54,5 m²', $prompt->user );
		$this->assertStringContainsString( '- Nearest school: School 1, about 4 min walk', $prompt->user );
		$this->assertStringContainsString( '- Nearest park: Park 1, about 7 min walk', $prompt->user );
		$this->assertStringNotContainsString( 'supermarket', $prompt->user ); // Nothing found: nothing claimed.
	}

	public function test_writer_cleans_markdown_from_model_output(): void {
		$messy = new class() implements AiProvider {
			public function is_available(): bool {
				return true;
			}

			public function name(): string {
				return 'messy';
			}

			public function generate_text( AiPrompt $prompt ): string {
				return "## Opis\n\n**Svetao** stan na odličnoj lokaciji.\n\n\n\nBlizu parka.";
			}
		};

		$text = ( new ListingWriter( $messy, new ListingPromptBuilder() ) )->write_description( PropertyFactory::make(), Language::Serbian );

		$this->assertSame( "Opis\n\nSvetao stan na odličnoj lokaciji.\n\nBlizu parka.", $text );
	}

	public function test_writer_with_fake_provider_works_offline(): void {
		$fake = new FakeAiProvider();
		$text = ( new ListingWriter( $fake, new ListingPromptBuilder() ) )->write_description( PropertyFactory::make(), Language::Serbian );

		$this->assertStringStartsWith( '[DEMO]', $text );
		$this->assertCount( 1, $fake->prompts() );
	}

	public function test_alt_text_is_limited_to_125_characters(): void {
		$long = new class() implements AiProvider {
			public function is_available(): bool {
				return true;
			}

			public function name(): string {
				return 'long';
			}

			public function generate_text( AiPrompt $prompt ): string {
				return str_repeat( 'Svetla dnevna soba sa pogledom ', 10 );
			}
		};

		$alt = ( new ListingWriter( $long, new ListingPromptBuilder() ) )->write_alt_text( PropertyFactory::make(), Language::Serbian, '/tmp/x.jpg', 'image/jpeg' );

		$this->assertLessThanOrEqual( 125, mb_strlen( $alt ) );
		$this->assertStringEndsWith( '…', $alt );
	}

	public function test_disabled_provider_throws_a_clear_exception(): void {
		$this->expectException( AiException::class );

		( new ListingWriter( new DisabledAiProvider(), new ListingPromptBuilder() ) )->write_description( PropertyFactory::make(), Language::English );
	}
}
