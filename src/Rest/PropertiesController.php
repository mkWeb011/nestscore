<?php

declare(strict_types=1);

namespace NestScore\Rest;

use NestScore\Contracts\HasHooks;
use NestScore\Domain\ListingPurpose;
use NestScore\Domain\PropertyQuery;
use NestScore\Domain\PropertyRepository;
use NestScore\Domain\PropertyType;
use NestScore\Geo\PropertyEnricher;
use NestScore\Rendering\CardRenderer;
use NestScore\Support\Hooks;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * GET  /wp-json/nestscore/v1/properties             search (public)
 * GET  /wp-json/nestscore/v1/properties/{id}        one listing (public if published)
 * POST /wp-json/nestscore/v1/properties/{id}/enrich geocode + location facts now (editors)
 *
 * The controller is thin: validate input -> call a service -> shape the response.
 * Laravel equivalent: a controller + Form Request validation + API Resource.
 */
final class PropertiesController implements HasHooks {

	public const NAMESPACE = 'nestscore/v1';

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly PropertyTransformer $transformer,
		private readonly PropertyEnricher $enricher,
		private readonly CardRenderer $cards,
	) {}

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'rest_api_init', $this->register_routes( ... ) );
	}

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/properties',
			array(
				'methods'             => 'GET',
				'callback'            => $this->index( ... ),
				'permission_callback' => '__return_true', // Public listings. Always declare it explicitly.
				'args'                => $this->collection_args(),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/properties/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => $this->show( ... ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'      => $this->id_arg(),
					'profile' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/properties/(?P<id>\d+)/enrich',
			array(
				'methods'             => 'POST',
				'callback'            => $this->enrich( ... ),
				'permission_callback' => $this->can_edit( ... ),
				'args'                => array( 'id' => $this->id_arg() ),
			)
		);
	}

	public function index( WP_REST_Request $request ): WP_REST_Response {
		$query  = PropertyQuery::from_array( $request->get_params() );
		$result = $this->properties->search( $query );

		$data = array(
			'items'       => array_map( $this->transformer->to_array( ... ), $result->items ),
			'total'       => $result->total,
			'total_pages' => $result->total_pages(),
			'page'        => $query->page,
		);

		if ( 'html' === $request->get_param( 'format' ) ) {
			$data['html'] = $this->cards->render_list( $result );
		}

		$response = new WP_REST_Response( $data, 200 );
		// Same pagination headers core endpoints use.
		$response->header( 'X-WP-Total', (string) $result->total );
		$response->header( 'X-WP-TotalPages', (string) $result->total_pages() );

		return $response;
	}

	public function show( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id       = (int) $request->get_param( 'id' );
		$property = $this->properties->find( $id );

		// Drafts are "not found" for visitors: don't reveal that the ID exists.
		if ( null === $property || ( ! $property->is_published() && ! current_user_can( 'read_post', $id ) ) ) {
			return new WP_Error( 'nestscore_not_found', __( 'Property not found.', 'nestscore' ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response( $this->transformer->to_array( $property, $this->profile_param( $request ) ), 200 );
	}

	public function enrich( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$result = $this->enricher->enrich( (int) $request->get_param( 'id' ), (bool) $request->get_param( 'force' ) );

		if ( ! $result->ok ) {
			return new WP_Error( 'nestscore_enrich_failed', $result->message, array( 'status' => 422 ) );
		}

		$data                   = $result->to_array();
		$data['location_score'] = null === $result->report ? null : $this->transformer->location_score( $result->report );

		return new WP_REST_Response( $data, 200 );
	}

	private function profile_param( WP_REST_Request $request ): ?string {
		$profile = $request->get_param( 'profile' );

		return is_string( $profile ) && '' !== $profile ? sanitize_key( $profile ) : null;
	}

	public function can_edit( WP_REST_Request $request ): bool {
		return current_user_can( 'edit_post', (int) $request->get_param( 'id' ) );
	}

	/**
	 * Declaring "type" makes WordPress validate AND cast each argument before
	 * our callback runs. Invalid input gets an automatic 400 response.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function collection_args(): array {
		return array(
			'city'      => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_title',
			),
			'type'      => array(
				'type' => 'string',
				'enum' => PropertyType::values(),
			),
			'purpose'   => array(
				'type' => 'string',
				'enum' => ListingPurpose::values(),
			),
			'min_price' => array(
				'type'    => 'integer',
				'minimum' => 0,
			),
			'max_price' => array(
				'type'    => 'integer',
				'minimum' => 0,
			),
			'min_rooms' => array(
				'type'    => 'number',
				'minimum' => 0,
			),
			'page'      => array(
				'type'    => 'integer',
				'default' => 1,
				'minimum' => 1,
			),
			'per_page'  => array(
				'type'    => 'integer',
				'default' => PropertyQuery::DEFAULT_PER_PAGE,
				'minimum' => 1,
				'maximum' => PropertyQuery::MAX_PER_PAGE,
			),
			'format'    => array(
				'type'    => 'string',
				'enum'    => array( 'json', 'html' ),
				'default' => 'json',
			),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function id_arg(): array {
		return array(
			'type'     => 'integer',
			'minimum'  => 1,
			'required' => true,
		);
	}
}
