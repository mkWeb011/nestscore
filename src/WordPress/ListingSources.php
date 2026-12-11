<?php

declare(strict_types=1);

namespace NestScore\WordPress;

defined( 'ABSPATH' ) || exit;

/**
 * Registry of the ListingSources add-ons provide.
 *
 * The free plugin registers none: it works with its own post type. The
 * registry exists so that an add-on can teach NestScore new post types without
 * touching a single line of the free plugin (Open/Closed principle).
 */
final class ListingSources {

	public const FILTER = 'nestscore_listing_sources';

	/** @var array<string, ListingSource>|null Post type => source. */
	private ?array $sources = null;

	/** @return array<string, ListingSource> Only sources whose theme/plugin is active. */
	public function all(): array {
		if ( null !== $this->sources ) {
			return $this->sources;
		}

		$this->sources = array();
		$registered    = apply_filters( 'nestscore_listing_sources', array() );

		foreach ( is_array( $registered ) ? $registered : array() as $source ) {
			if ( $source instanceof ListingSource && $source->is_available() && PropertyPostType::NAME !== $source->post_type() ) {
				$this->sources[ $source->post_type() ] = $source;
			}
		}

		return $this->sources;
	}

	public function for_post_type( string $post_type ): ?ListingSource {
		return $this->all()[ $post_type ] ?? null;
	}

	/** @return list<string> Our post type plus every active source's post type. */
	public function post_types(): array {
		return array_values( array_unique( array_merge( array( PropertyPostType::NAME ), array_keys( $this->all() ) ) ) );
	}

	public function supports( string $post_type ): bool {
		return in_array( $post_type, $this->post_types(), true );
	}

	/** Forget the cached list (tests, or after a theme switch in the same request). */
	public function reset(): void {
		$this->sources = null;
	}
}
