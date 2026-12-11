<?php

declare(strict_types=1);

namespace NestScore\WordPress;

use NestScore\Contracts\HasHooks;
use NestScore\Domain\Language;
use NestScore\Domain\ListingPurpose;
use NestScore\Domain\PropertyType;
use NestScore\Support\Hooks;

defined( 'ABSPATH' ) || exit;

/**
 * Registers every meta key with a type, a schema and a sanitizer.
 *
 * register_post_meta() is the "migration" of the WordPress world: it declares
 * the shape of the data, exposes it to the REST API / block editor
 * (show_in_rest) and guarantees that whatever is saved gets sanitized.
 */
final class PropertyMeta implements HasHooks {

	public const PRICE              = 'nestscore_price';
	public const AREA               = 'nestscore_area';
	public const ROOMS              = 'nestscore_rooms';
	public const FLOOR              = 'nestscore_floor';
	public const TYPE               = 'nestscore_type';
	public const PURPOSE            = 'nestscore_purpose';
	public const ADDRESS            = 'nestscore_address';
	public const LAT                = 'nestscore_lat';
	public const LNG                = 'nestscore_lng';
	public const GEOCODED_ADDRESS   = 'nestscore_geocoded_address';
	public const LOCATION           = 'nestscore_location';
	public const DESCRIPTION_PREFIX = 'nestscore_desc_';

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'init', $this->register( ... ) );
	}

	public function register(): void {
		foreach ( $this->definitions() as $key => $args ) {
			register_post_meta(
				PropertyPostType::NAME,
				$key,
				$args + array(
					'single'        => true,
					'auth_callback' => $this->can_edit( ... ),
				)
			);
		}
	}

	/**
	 * WordPress calls this as ($allowed, $meta_key, $object_id, $user_id, $cap, $caps).
	 * Boundary rule: values coming FROM WordPress are typed loosely (mixed) and cast,
	 * because with strict_types=1 a wrong scalar type would be a fatal TypeError.
	 */
	public function can_edit( mixed $allowed, mixed $meta_key, mixed $object_id ): bool {
		return current_user_can( 'edit_post', (int) $object_id );
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function definitions(): array {
		$definitions = array(
			self::PRICE            => array(
				'type'              => 'integer',
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => static fn ( mixed $value ): int => max( 0, (int) $value ),
			),
			self::AREA             => array(
				'type'              => 'number',
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => static fn ( mixed $value ): float => max( 0.0, round( (float) $value, 2 ) ),
			),
			self::ROOMS            => array(
				'type'              => 'number',
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => static fn ( mixed $value ): float => max( 0.0, round( (float) $value * 2 ) / 2 ), // 0.5 steps: "2.5 rooms".
			),
			self::FLOOR            => array(
				'type'              => 'integer',
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => static fn ( mixed $value ): int => (int) $value, // Negative = basement.
			),
			self::TYPE             => array(
				'type'              => 'string',
				'default'           => PropertyType::Apartment->value,
				'show_in_rest'      => array( 'schema' => array( 'enum' => PropertyType::values() ) ),
				'sanitize_callback' => static fn ( mixed $value ): string => PropertyType::tryFrom( (string) $value )?->value ?? PropertyType::Apartment->value,
			),
			self::PURPOSE          => array(
				'type'              => 'string',
				'default'           => ListingPurpose::Sale->value,
				'show_in_rest'      => array( 'schema' => array( 'enum' => ListingPurpose::values() ) ),
				'sanitize_callback' => static fn ( mixed $value ): string => ListingPurpose::tryFrom( (string) $value )?->value ?? ListingPurpose::Sale->value,
			),
			self::ADDRESS          => array(
				'type'              => 'string',
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
			),
			// Written by the enrichment service; visible (read) in the editor.
			self::LAT              => array(
				'type'         => 'number',
				'default'      => 0,
				'show_in_rest' => true,
			),
			self::LNG              => array(
				'type'         => 'number',
				'default'      => 0,
				'show_in_rest' => true,
			),
			// Internal: not exposed over REST at all.
			self::GEOCODED_ADDRESS => array(
				'type'         => 'string',
				'default'      => '',
				'show_in_rest' => false,
			),
			self::LOCATION         => array(
				'type'         => 'string', // JSON of LocationReport::to_array().
				'default'      => '',
				'show_in_rest' => false,
			),
		);

		foreach ( Language::cases() as $language ) {
			$definitions[ self::DESCRIPTION_PREFIX . $language->value ] = array(
				'type'              => 'string',
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
			);
		}

		return $definitions;
	}
}
