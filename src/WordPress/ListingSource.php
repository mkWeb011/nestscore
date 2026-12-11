<?php

declare(strict_types=1);

namespace NestScore\WordPress;

use NestScore\Domain\Property;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Port: "listings that live in someone else's post type".
 *
 * Real estate themes (Houzez, RealHomes, WP Residence, Estatik...) store
 * listings in their own post types and meta keys. A ListingSource translates
 * one of those posts into our Property, so the location score, the map and
 * every block work on it unchanged (Adapter pattern).
 *
 * Register one with the `nestscore_listing_sources` filter.
 */
interface ListingSource {

	/** Post type handled by this source, e.g. "property". */
	public function post_type(): string;

	/** Human name for the settings screen, e.g. "Houzez". */
	public function label(): string;

	/** True when the theme/plugin this source adapts is installed and active. */
	public function is_available(): bool;

	/**
	 * @param array<string, mixed> $meta Single values of every meta key of the post.
	 */
	public function to_property( WP_Post $post, array $meta ): ?Property;
}
