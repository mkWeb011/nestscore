<?php

declare(strict_types=1);

namespace NestScore\Ai;

use NestScore\Contracts\HasHooks;
use NestScore\Domain\Language;
use NestScore\Domain\PropertyRepository;
use NestScore\Rest\PropertiesController;
use NestScore\Support\Hooks;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * POST /wp-json/nestscore/v1/properties/{id}/description  {"language": "sr"}
 * POST /wp-json/nestscore/v1/properties/{id}/alt-text     {"language": "sr"}
 *
 * AI runs ONLY here, when an agent clicks a button. Never on a page view:
 * 1,000 visitors and 5 new listings = 5 AI calls, not 1,000.
 */
final class AiController implements HasHooks {

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly ListingWriter $writer,
	) {}

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'rest_api_init', $this->register_routes( ... ) );
	}

	public function register_routes(): void {
		$args = array(
			'id'       => array(
				'type'     => 'integer',
				'minimum'  => 1,
				'required' => true,
			),
			'language' => array(
				'type'     => 'string',
				'enum'     => Language::values(),
				'required' => true,
			),
		);

		register_rest_route(
			PropertiesController::NAMESPACE,
			'/properties/(?P<id>\d+)/description',
			array(
				'methods'             => 'POST',
				'callback'            => $this->description( ... ),
				'permission_callback' => $this->can_edit( ... ),
				'args'                => $args,
			)
		);

		register_rest_route(
			PropertiesController::NAMESPACE,
			'/properties/(?P<id>\d+)/alt-text',
			array(
				'methods'             => 'POST',
				'callback'            => $this->alt_text( ... ),
				'permission_callback' => $this->can_edit( ... ),
				'args'                => $args,
			)
		);
	}

	public function description( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id       = (int) $request->get_param( 'id' );
		$language = Language::from( (string) $request->get_param( 'language' ) );
		$property = $this->properties->find( $id );

		if ( null === $property ) {
			return new WP_Error( 'nestscore_not_found', __( 'Property not found.', 'nestscore' ), array( 'status' => 404 ) );
		}

		try {
			$text = $this->writer->write_description( $property, $language );
		} catch ( AiException $error ) {
			return $this->error( $error );
		}

		$this->properties->save_description( $id, $language, $text );

		return new WP_REST_Response(
			array(
				'language' => $language->value,
				'text'     => $text,
				'provider' => $this->writer->provider_name(),
			),
			200
		);
	}

	public function alt_text( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id            = (int) $request->get_param( 'id' );
		$property      = $this->properties->find( $id );
		$attachment_id = (int) get_post_thumbnail_id( $id );

		if ( null === $property || 0 === $attachment_id ) {
			return new WP_Error( 'nestscore_no_image', __( 'Set a featured image first.', 'nestscore' ), array( 'status' => 422 ) );
		}

		$file = get_attached_file( $attachment_id );
		$mime = get_post_mime_type( $attachment_id );

		if ( ! is_string( $file ) || ! is_readable( $file ) || ! is_string( $mime ) ) {
			return new WP_Error( 'nestscore_no_image', __( 'The featured image file is missing.', 'nestscore' ), array( 'status' => 422 ) );
		}

		try {
			$alt = $this->writer->write_alt_text( $property, Language::from( (string) $request->get_param( 'language' ) ), $file, $mime );
		} catch ( AiException $error ) {
			return $this->error( $error );
		}

		update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );

		return new WP_REST_Response(
			array(
				'attachment_id' => $attachment_id,
				'alt'           => $alt,
			),
			200
		);
	}

	public function can_edit( WP_REST_Request $request ): bool {
		return current_user_can( 'edit_post', (int) $request->get_param( 'id' ) );
	}

	private function error( AiException $error ): WP_Error {
		$status = $this->writer->is_available() ? 502 : 503; // 502: provider failed. 503: nothing configured.

		return new WP_Error( 'nestscore_ai_error', $error->getMessage(), array( 'status' => $status ) );
	}
}
