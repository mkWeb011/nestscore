<?php

declare(strict_types=1);

namespace NestScore\Ai;

use NestScore\Domain\Amenity;
use NestScore\Domain\Language;
use NestScore\Domain\Property;
use NestScore\Support\Formatter;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a Property into an AI prompt. Pure and unit-tested.
 *
 * Prompt rules that matter in production:
 * - the system instruction forbids inventing facts (no fake "sea view"),
 * - facts are a plain bullet list, easy for the model to follow,
 * - output format is fixed (no markdown) so we can save it as-is.
 */
final class ListingPromptBuilder {

	public function build( Property $property, Language $language ): AiPrompt {
		$system = implode(
			' ',
			array(
				'You are an experienced real estate copywriter.',
				sprintf( 'Write in %s.', $language->prompt_name() ),
				'Use ONLY the facts provided. Never invent features, views, distances or prices.',
				'Plain text only: no markdown, no headings, no emojis, no bullet points.',
				'Two or three short paragraphs, at most 160 words.',
			)
		);

		$user = "Write a listing description for this property.\n\nFACTS:\n" . implode( "\n", $this->facts( $property ) );

		return new AiPrompt( user: $user, system: $system );
	}

	public function build_alt_text( Property $property, Language $language, string $file_path, string $mime_type ): AiPrompt {
		return new AiPrompt(
			user: sprintf(
				'Write image alt text (max 125 characters) for a photo of this listing: %s, %s.',
				$property->type->value,
				'' !== $property->city ? $property->city : 'unknown city'
			),
			system: sprintf( 'Write in %s. Describe only what is visible. Return one plain sentence.', $language->prompt_name() ),
			file_path: $file_path,
			mime_type: $mime_type,
		);
	}

	/**
	 * @return list<string>
	 */
	private function facts( Property $property ): array {
		$facts = array(
			'- Type: ' . $property->type->value,
			'- Listing: ' . ( 'rent' === $property->purpose->value ? 'for rent' : 'for sale' ),
		);

		if ( '' !== $property->city ) {
			$facts[] = '- City: ' . $property->city;
		}

		if ( '' !== $property->address ) {
			$facts[] = '- Street: ' . $property->address;
		}

		if ( null !== $property->price ) {
			$facts[] = '- Price: ' . Formatter::price( $property->price );
		}

		if ( null !== $property->area ) {
			$facts[] = '- Area: ' . Formatter::area( $property->area );
		}

		if ( null !== $property->rooms ) {
			$facts[] = '- Rooms: ' . Formatter::number( $property->rooms );
		}

		if ( null !== $property->floor ) {
			$facts[] = '- Floor: ' . ( $property->floor < 0 ? 'basement' : ( 0 === $property->floor ? 'ground floor' : (string) $property->floor ) );
		}

		if ( array() !== $property->features ) {
			$facts[] = '- Features: ' . implode( ', ', $property->features );
		}

		if ( null !== $property->location ) {
			$verb = $property->location->is_estimated() ? 'about ' : '';

			foreach ( Amenity::cases() as $amenity ) {
				$nearest = $property->location->nearest( $amenity );

				if ( null !== $nearest && null !== $nearest->rounded_minutes() ) {
					$facts[] = sprintf(
						'- Nearest %s: %s, %s%d min walk',
						$amenity->prompt_label(),
						$nearest->display_name(),
						$verb,
						$nearest->rounded_minutes()
					);
				}
			}
		}

		return $facts;
	}
}
