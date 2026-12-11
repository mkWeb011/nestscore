<?php

declare(strict_types=1);

namespace NestScore\Rendering;

use NestScore\Domain\PropertySearchResult;
use NestScore\Rest\PropertyTransformer;
use NestScore\Support\View;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the result list HTML.
 *
 * Used by the search block (first page load) AND by the REST endpoint
 * (?format=html, when filters change). One PHP template = one source of truth
 * for the card markup; JavaScript never builds cards itself.
 */
final class CardRenderer {

	public function __construct(
		private readonly View $view,
		private readonly PropertyTransformer $transformer,
	) {}

	public function render_list( PropertySearchResult $result ): string {
		$cards = array_map(
			fn ( $property ): string => $this->view->render( 'property-card', array( 'property' => $this->transformer->to_array( $property ) ) ),
			$result->items
		);

		return $this->view->render(
			'property-results',
			array(
				'cards'       => $cards,
				'total'       => $result->total,
				'page'        => $result->query->page,
				'total_pages' => $result->total_pages(),
			)
		);
	}
}
