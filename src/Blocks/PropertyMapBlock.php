<?php

declare(strict_types=1);

namespace NestScore\Blocks;

use NestScore\Domain\Amenity;
use NestScore\Domain\NearbyPlace;
use NestScore\Domain\Property;
use NestScore\Domain\PropertyRepository;
use NestScore\Support\Formatter;
use NestScore\Support\Settings;
use NestScore\Support\View;

defined( 'ABSPATH' ) || exit;

/**
 * Block "nestscore/property-map": one listing with the places around it, or
 * every listing.
 *
 * All data travels to the browser as ONE JSON attribute: no extra request,
 * nothing to cache-bust, and the page works with any caching plugin.
 */
final class PropertyMapBlock implements DynamicBlock {

	private const MAX_MARKERS = 200;

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly Settings $settings,
		private readonly View $view,
	) {}

	public function render( array $attributes, string $content = '', mixed $block = null ): string {
		$mode = 'all' === ( $attributes['mode'] ?? 'current' ) ? 'all' : 'current';

		return $this->render_for( 'all' === $mode ? 0 : LocationScoreBlock::current_post_id( $block ), $attributes );
	}

	/**
	 * @param int                  $post_id 0 = every listing.
	 * @param array<string, mixed> $attributes
	 */
	public function render_for( int $post_id, array $attributes = array() ): string {
		$height     = max( 220, min( 900, (int) ( $attributes['height'] ?? 380 ) ) );
		$properties = $this->properties_for( $post_id );

		if ( array() === $properties ) {
			return '';
		}

		$places    = array();
		$estimated = true;

		// Places around ONE listing: the "what is nearby" map.
		if ( 1 === count( $properties ) && (bool) ( $attributes['showNearby'] ?? true ) && null !== $properties[0]->location ) {
			$places    = array_map( $this->place( ... ), $properties[0]->location->all_places() );
			$estimated = $properties[0]->location->is_estimated();
		}

		$config = array(
			'tileUrl'     => $this->settings->tile_url,
			'attribution' => $this->settings->tile_attribution,
			'markers'     => array_map( $this->marker( ... ), $properties ),
			'places'      => $places,
			'estimated'   => $estimated,
			'legend'      => array() === $places ? new \stdClass() : Amenity::legend(),
			'labels'      => array(
				'zoomIn'     => __( 'Zoom in', 'nestscore' ),
				'zoomOut'    => __( 'Zoom out', 'nestscore' ),
				'close'      => __( 'Close', 'nestscore' ),
				'scrollHint' => __( 'Use Ctrl + scroll to zoom the map', 'nestscore' ),
				/* translators: %d: minutes on foot. */
				'minutes'    => __( '%d min walk', 'nestscore' ),
				/* translators: %d: estimated minutes on foot. */
				'estimated'  => __( '~%d min walk', 'nestscore' ),
			),
		);

		// Enqueued only when a map is actually on the page.
		wp_enqueue_script( 'nestscore-map' );
		wp_enqueue_style( 'nestscore-map' );

		return $this->view->render(
			'property-map',
			array(
				'wrapper_attributes' => LocationScoreBlock::wrapper( 'nestscore-map' ),
				'config_json'        => (string) wp_json_encode( $config ),
				'height'             => $height,
				'count'              => count( $properties ),
				'has_places'         => array() !== $places,
			)
		);
	}

	/**
	 * @return list<Property>
	 */
	private function properties_for( int $post_id ): array {
		if ( 0 === $post_id ) {
			return $this->properties->with_location( self::MAX_MARKERS );
		}

		$property = $this->properties->find( $post_id );

		return null !== $property && $property->has_location() ? array( $property ) : array();
	}

	/**
	 * @return array{lat: float, lng: float, title: string, url: string, price: string}
	 */
	private function marker( Property $property ): array {
		return array(
			'lat'   => (float) $property->coordinates?->lat,
			'lng'   => (float) $property->coordinates?->lng,
			'title' => $property->title,
			'url'   => $property->url,
			'price' => Formatter::price( $property->price ),
		);
	}

	/**
	 * @return array{lat: float, lng: float, amenity: string, name: string, minutes: int|null}
	 */
	private function place( NearbyPlace $place ): array {
		return array(
			'lat'     => $place->coordinates->lat,
			'lng'     => $place->coordinates->lng,
			'amenity' => $place->amenity->value,
			'name'    => $place->display_name(),
			'minutes' => $place->rounded_minutes(),
		);
	}
}
