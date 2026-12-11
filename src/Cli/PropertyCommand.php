<?php

declare(strict_types=1);

namespace NestScore\Cli;

use NestScore\Ai\AiException;
use NestScore\Ai\ListingWriter;
use NestScore\Domain\Language;
use NestScore\Domain\Property;
use NestScore\Domain\PropertyRepository;
use NestScore\Domain\PropertyStats;
use NestScore\Geo\PropertyEnricher;
use NestScore\Geo\ScoreProfiles;
use NestScore\Support\Settings;
use WP_CLI;

use function WP_CLI\Utils\format_items;
use function WP_CLI\Utils\make_progress_bar;

defined( 'ABSPATH' ) || exit;

/**
 * Manage NestScore listings from the command line.
 *
 * WP-CLI turns every public method into a subcommand and reads the docblock
 * as the help text: `wp help nestscore enrich`.
 */
final class PropertyCommand {

	public function __construct(
		private readonly PropertyRepository $properties,
		private readonly PropertyEnricher $enricher,
		private readonly ListingWriter $writer,
		private readonly Settings $settings,
		private readonly ScoreProfiles $profiles,
	) {}

	/**
	 * Geocode listings and collect their location data (nearby places, walking times).
	 *
	 * ## OPTIONS
	 *
	 * [<id>...]
	 * : One or more listing IDs.
	 *
	 * [--stale]
	 * : Process listings without a score or with an outdated one.
	 *
	 * [--limit=<number>]
	 * : Maximum listings with --stale.
	 * ---
	 * default: 50
	 * ---
	 *
	 * [--force]
	 * : Geocode again even if coordinates exist.
	 *
	 * ## EXAMPLES
	 *
	 *     wp nestscore enrich 42 43
	 *     wp nestscore enrich --stale --limit=100
	 *
	 * @param list<string>               $args
	 * @param array<string, string|bool> $assoc_args
	 */
	public function enrich( array $args, array $assoc_args ): void {
		$ids = array_map( 'intval', $args );

		if ( isset( $assoc_args['stale'] ) ) {
			$ids = $this->properties->ids_needing_enrichment( max( 1, (int) ( $assoc_args['limit'] ?? 50 ) ), $this->settings->cache_days );

			if ( array() === $ids ) {
				WP_CLI::success( 'Every listing already has a fresh score. Nothing to do.' );

				return;
			}
		}

		if ( array() === $ids ) {
			WP_CLI::error( 'Pass listing IDs or --stale.' );
		}

		$force    = isset( $assoc_args['force'] );
		$progress = make_progress_bar( 'Enriching listings', count( $ids ) );
		$failed   = 0;

		foreach ( $ids as $id ) {
			$result = $this->enricher->enrich( $id, $force );

			if ( ! $result->ok ) {
				++$failed;
				WP_CLI::warning( sprintf( '#%d: %s', $id, $result->message ) );
			}

			$progress->tick();
		}

		$progress->finish();

		if ( $failed > 0 ) {
			WP_CLI::warning( sprintf( '%d of %d listings failed.', $failed, count( $ids ) ) );

			return;
		}

		WP_CLI::success( sprintf( '%d listings enriched.', count( $ids ) ) );
	}

	/**
	 * Write a listing description with AI.
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : Listing ID.
	 *
	 * [--lang=<lang>]
	 * : Language code.
	 * ---
	 * default: sr
	 * options:
	 *   - sr
	 *   - en
	 *   - de
	 * ---
	 *
	 * [--save]
	 * : Store the text on the listing.
	 *
	 * ## EXAMPLES
	 *
	 *     wp nestscore describe 42 --lang=en --save
	 *
	 * @param list<string>               $args
	 * @param array<string, string|bool> $assoc_args
	 */
	public function describe( array $args, array $assoc_args ): void {
		$id       = (int) ( $args[0] ?? 0 );
		$language = Language::tryFrom( (string) ( $assoc_args['lang'] ?? 'sr' ) ) ?? Language::Serbian;
		$property = $this->properties->find( $id );

		if ( null === $property ) {
			WP_CLI::error( sprintf( 'Listing #%d not found.', $id ) );
		}

		try {
			$text = $this->writer->write_description( $property, $language );
		} catch ( AiException $error ) {
			WP_CLI::error( $error->getMessage() );
		}

		WP_CLI::line( $text );

		if ( isset( $assoc_args['save'] ) ) {
			$this->properties->save_description( $id, $language, $text );
			WP_CLI::success( 'Saved.' );
		}
	}

	/**
	 * Show listing statistics per city.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 * ---
	 *
	 * @param list<string>               $args
	 * @param array<string, string|bool> $assoc_args
	 */
	public function stats( array $args, array $assoc_args ): void {
		$rows = PropertyStats::per_city(
			$this->properties->all(),
			fn ( Property $property ): ?int => null === $property->location ? null : $this->profiles->score( $property->location )->total
		);

		format_items( (string) ( $assoc_args['format'] ?? 'table' ), $rows, array( 'city', 'count', 'avg_price', 'avg_price_m2', 'avg_score' ) );
	}
}
