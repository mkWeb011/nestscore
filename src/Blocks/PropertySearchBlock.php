<?php

declare(strict_types=1);

namespace NestScore\Blocks;

use NestScore\Domain\ListingPurpose;
use NestScore\Domain\PropertyQuery;
use NestScore\Domain\PropertyRepository;
use NestScore\Domain\PropertyType;
use NestScore\Rendering\CardRenderer;
use NestScore\Rest\PropertiesController;
use NestScore\Support\View;

defined( 'ABSPATH' ) || exit;

/**
 * Search form + results.
 *
 * Progressive enhancement: the form is a normal GET form, so it works with
 * JavaScript disabled (and search engines can crawl results). view.js then
 * upgrades it: no page reloads, results fetched from the REST API as HTML.
 */
final class PropertySearchBlock implements DynamicBlock {

	/** "type" and "page" are WordPress query vars, so form fields get a prefix. */
	public const FIELD_PREFIX = 'nestscore_';

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly CardRenderer $cards,
		private readonly View $view,
	) {}

	public function render( array $attributes, string $content = '', mixed $block = null ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only search form.
		$input = wp_unslash( $_GET );

		return $this->render_with_input( $attributes, is_array( $input ) ? $input : array() );
	}

	/**
	 * Separated from render() so tests can pass input without touching $_GET.
	 *
	 * @param array<string, mixed> $attributes
	 * @param array<mixed>         $input
	 */
	public function render_with_input( array $attributes, array $input ): string {
		$per_page = max( 3, min( 24, (int) ( $attributes['perPage'] ?? 9 ) ) );
		$defaults = array();

		$default_purpose = $attributes['defaultPurpose'] ?? '';

		if ( is_string( $default_purpose ) && in_array( $default_purpose, ListingPurpose::values(), true ) ) {
			$defaults[ self::FIELD_PREFIX . 'purpose' ] = $default_purpose;
		}

		// Priority: block settings (per page) > URL input > block defaults.
		$query = PropertyQuery::from_array(
			array_merge( $defaults, $input, array( self::FIELD_PREFIX . 'per_page' => $per_page ) ),
			self::FIELD_PREFIX
		);

		return $this->view->render(
			'property-search',
			array(
				'wrapper_attributes' => get_block_wrapper_attributes(
					array(
						'class'          => 'nestscore-search',
						'data-nestscore-search' => '',
						'data-rest'      => esc_url_raw( rest_url( PropertiesController::NAMESPACE . '/properties' ) ),
						'data-per-page'  => (string) $per_page,
					)
				),
				'prefix'             => self::FIELD_PREFIX,
				'filters'            => $query->filters(),
				'cities'             => $this->properties->cities(),
				'types'              => PropertyType::options(),
				'purposes'           => ListingPurpose::options(),
				'show_filters'       => (bool) ( $attributes['showFilters'] ?? true ),
				'results_html'       => $this->cards->render_list( $this->properties->search( $query ) ),
			)
		);
	}
}
