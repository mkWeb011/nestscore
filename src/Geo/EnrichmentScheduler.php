<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Contracts\HasHooks;
use NestScore\Domain\PropertyRepository;
use NestScore\Support\Hooks;
use NestScore\Support\Logger;
use NestScore\Support\Settings;
use NestScore\WordPress\ListingSources;

defined( 'ABSPATH' ) || exit;

/**
 * Background jobs with WP-Cron.
 *
 * Why not enrich directly in save_post?
 *  1. Speed: two external API calls would make "Save" take seconds.
 *  2. Correctness: in the block editor, save_post fires BEFORE the REST API
 *     writes the meta fields, so the new address would not be saved yet.
 * A single event 10 seconds later solves both. Laravel: a queued Job.
 */
final class EnrichmentScheduler implements HasHooks {

	public const SINGLE_HOOK = 'nestscore_enrich_property';
	public const DAILY_HOOK  = 'nestscore_daily_refresh';

	private const DAILY_BATCH = 20;

	public function __construct(
		private readonly PropertyEnricher $enricher,
		private readonly PropertyRepository $properties,
		private readonly Settings $settings,
		private readonly Logger $logger,
		private readonly ListingSources $sources,
	) {}

	public function hooks( Hooks $hooks ): void {
		// Generic save_post: our post type AND every theme post type an add-on registered.
		$hooks->action( 'save_post', $this->on_save( ... ), 20, 2 );
		$hooks->action( self::SINGLE_HOOK, $this->run_single( ... ), 10, 1 );
		$hooks->action( self::DAILY_HOOK, $this->run_daily( ... ), 10, 0 );
	}

	public function on_save( mixed $post_id, mixed $post = null ): void {
		$post_id   = (int) $post_id;
		$post_type = is_object( $post ) && isset( $post->post_type ) ? (string) $post->post_type : (string) get_post_type( $post_id );

		if ( ! $this->settings->external_services || ! $this->sources->supports( $post_type ) ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$this->schedule( $post_id );
	}

	public function schedule( int $post_id, int $delay_seconds = 10 ): bool {
		$args = array( $post_id );

		// Saving 5 times in a row must not create 5 jobs.
		if ( false !== wp_next_scheduled( self::SINGLE_HOOK, $args ) ) {
			return false;
		}

		return true === wp_schedule_single_event( time() + $delay_seconds, self::SINGLE_HOOK, $args );
	}

	public function run_single( mixed $post_id ): void {
		$result = $this->enricher->enrich( (int) $post_id );

		if ( ! $result->ok ) {
			$this->logger->warning( 'Enrichment failed', $result->to_array() );
		}
	}

	public function run_daily(): void {
		if ( ! $this->settings->external_services ) {
			return;
		}

		$ids = $this->properties->ids_needing_enrichment( self::DAILY_BATCH, $this->settings->cache_days );

		foreach ( $ids as $id ) {
			$this->run_single( $id );
		}

		$this->logger->info( 'Daily refresh finished', array( 'count' => count( $ids ) ) );
	}
}
