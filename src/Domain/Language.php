<?php

declare(strict_types=1);

namespace NestScore\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Languages for AI-written descriptions. A backed enum: the string value is
 * what we store in the database and accept over REST.
 */
enum Language: string {

	case Serbian = 'sr';
	case English = 'en';
	case German  = 'de';

	/** Native name shown in the editor UI. */
	public function label(): string {
		return match ( $this ) {
			self::Serbian => 'Srpski',
			self::English => 'English',
			self::German  => 'Deutsch',
		};
	}

	/** How we name the language when instructing the AI model. */
	public function prompt_name(): string {
		return match ( $this ) {
			self::Serbian => 'Serbian (Latin script)',
			self::English => 'English',
			self::German  => 'German',
		};
	}

	/** @return list<string> */
	public static function values(): array {
		return array_column( self::cases(), 'value' );
	}
}
