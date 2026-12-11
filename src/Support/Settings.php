<?php

declare(strict_types=1);

namespace NestScore\Support;

use NestScore\Domain\Language;

defined( 'ABSPATH' ) || exit;

/**
 * Typed, immutable view of the plugin options.
 *
 * fromArray() is the ONLY place where raw option data is validated. The same
 * method doubles as the Settings API sanitize_callback, so the admin form and
 * the code that reads options can never disagree about what is valid.
 */
final readonly class Settings {

	public const OPTION = 'nestscore_settings';

	public const AI_MODE_WP   = 'wp';
	public const AI_MODE_DEMO = 'demo';
	public const AI_MODE_OFF  = 'off';

	public const AI_MODES = array( self::AI_MODE_WP, self::AI_MODE_DEMO, self::AI_MODE_OFF );

	public const DEFAULT_TILE_URL         = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
	public const DEFAULT_TILE_ATTRIBUTION = '© OpenStreetMap contributors';

	/**
	 * @param list<string> $languages Language codes offered in the editor.
	 */
	public function __construct(
		public string $contact_email = '',
		public string $country_code = 'rs',
		public int $search_radius = 800,
		public string $ai_mode = self::AI_MODE_WP,
		public int $cache_days = 30,
		public array $languages = array( 'sr', 'en' ),
		public bool $external_services = false,
		public string $ors_api_key = '',
		public string $tile_url = self::DEFAULT_TILE_URL,
		public string $tile_attribution = self::DEFAULT_TILE_ATTRIBUTION,
	) {}

	/** Real walking routes are used only with the site owner's own openrouteservice key. */
	public function has_routing(): bool {
		return '' !== $this->ors_api_key;
	}

	/**
	 * @param array<mixed> $raw
	 */
	public static function from_array( array $raw ): self {
		$defaults = new self();

		$email = is_string( $raw['contact_email'] ?? null ) ? trim( $raw['contact_email'] ) : '';
		$email = false !== filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : '';

		$country = is_string( $raw['country_code'] ?? null ) ? strtolower( trim( $raw['country_code'] ) ) : '';
		$country = 1 === preg_match( '/^[a-z]{2}$/', $country ) ? $country : $defaults->country_code;

		$ai_mode = is_string( $raw['ai_mode'] ?? null ) && in_array( $raw['ai_mode'], self::AI_MODES, true )
			? $raw['ai_mode']
			: $defaults->ai_mode;

		$languages = is_array( $raw['languages'] ?? null )
			? array_values( array_intersect( Language::values(), array_map( 'strval', $raw['languages'] ) ) )
			: $defaults->languages;

		$ors_key = is_string( $raw['ors_api_key'] ?? null ) ? trim( $raw['ors_api_key'] ) : '';
		$ors_key = 1 === preg_match( '/^[A-Za-z0-9=_\-]{20,200}$/', $ors_key ) ? $ors_key : '';

		$tile_url = is_string( $raw['tile_url'] ?? null ) ? trim( $raw['tile_url'] ) : '';
		$tile_url = self::is_valid_tile_url( $tile_url ) ? $tile_url : $defaults->tile_url;

		$attribution = is_string( $raw['tile_attribution'] ?? null ) ? trim( wp_strip_all_tags( $raw['tile_attribution'] ) ) : '';
		$attribution = '' !== $attribution ? mb_substr( $attribution, 0, 200 ) : $defaults->tile_attribution;

		return new self(
			contact_email: $email,
			country_code: $country,
			search_radius: self::clamp_int( $raw['search_radius'] ?? null, 300, 2000, $defaults->search_radius ),
			ai_mode: $ai_mode,
			cache_days: self::clamp_int( $raw['cache_days'] ?? null, 1, 365, $defaults->cache_days ),
			languages: array() === $languages ? array( Language::Serbian->value ) : $languages,
			external_services: ! empty( $raw['external_services'] ),
			ors_api_key: $ors_key,
			tile_url: $tile_url,
			tile_attribution: $attribution,
		);
	}

	/**
	 * @return array{contact_email: string, country_code: string, search_radius: int, ai_mode: string, cache_days: int, languages: list<string>, external_services: bool, ors_api_key: string, tile_url: string, tile_attribution: string}
	 */
	public function to_array(): array {
		return array(
			'contact_email'     => $this->contact_email,
			'country_code'      => $this->country_code,
			'search_radius'     => $this->search_radius,
			'ai_mode'           => $this->ai_mode,
			'cache_days'        => $this->cache_days,
			'languages'         => $this->languages,
			'external_services' => $this->external_services,
			'ors_api_key'       => $this->ors_api_key,
			'tile_url'          => $this->tile_url,
			'tile_attribution'  => $this->tile_attribution,
		);
	}

	/** HTTPS only (no mixed content) and the three placeholders a tile server needs. */
	public static function is_valid_tile_url( string $url ): bool {
		return str_starts_with( $url, 'https://' )
			&& str_contains( $url, '{z}' ) && str_contains( $url, '{x}' ) && str_contains( $url, '{y}' )
			&& false !== filter_var( str_replace( array( '{z}', '{x}', '{y}', '{s}', '{r}' ), '1', $url ), FILTER_VALIDATE_URL );
	}

	private static function clamp_int( mixed $value, int $min, int $max, int $fallback ): int {
		if ( ! is_numeric( $value ) ) {
			return $fallback;
		}

		return max( $min, min( $max, (int) $value ) );
	}
}
