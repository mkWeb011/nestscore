<?php

declare(strict_types=1);

namespace NestScore\Geo;

use NestScore\Domain\LocationReport;
use NestScore\Domain\LocationScore;
use NestScore\Domain\ScoreProfile;

defined( 'ABSPATH' ) || exit;

/**
 * Registry of score profiles + the one place that turns a report into scores.
 *
 * Extension point for add-ons:
 *
 *   add_filter( 'nestscore_score_profiles', function ( array $profiles ) {
 *       $profiles[] = new ScoreProfile( 'family', 'Family', array( 'school' => 30, ... ) );
 *       return $profiles;
 *   } );
 *
 * The filter is applied once per request (lazy), and everything it returns is
 * checked: a broken add-on cannot break the score block.
 */
final class ScoreProfiles {

	public const FILTER = 'nestscore_score_profiles';

	/** @var array<string, ScoreProfile>|null */
	private ?array $profiles = null;

	public function __construct( private readonly LocationScorer $scorer ) {}

	/** @return array<string, ScoreProfile> Slug => profile, the balanced profile first. */
	public function all(): array {
		if ( null !== $this->profiles ) {
			return $this->profiles;
		}

		$balanced       = ScoreProfile::balanced();
		$this->profiles = array( $balanced->slug => $balanced );
		$extra          = apply_filters( 'nestscore_score_profiles', array() );

		foreach ( is_array( $extra ) ? $extra : array() as $profile ) {
			if ( $profile instanceof ScoreProfile && ! isset( $this->profiles[ $profile->slug ] ) ) {
				$this->profiles[ $profile->slug ] = $profile;
			}
		}

		return $this->profiles;
	}

	public function get( string $slug ): ScoreProfile {
		return $this->all()[ $slug ] ?? $this->default();
	}

	public function default(): ScoreProfile {
		return $this->all()[ ScoreProfile::BALANCED ];
	}

	public function score( LocationReport $report, ?string $profile_slug = null ): LocationScore {
		return $this->scorer->score( $report, null === $profile_slug ? $this->default() : $this->get( $profile_slug ) );
	}

	/** @return array<string, LocationScore> Every profile's score for one report. */
	public function score_all( LocationReport $report ): array {
		return array_map( fn ( ScoreProfile $profile ): LocationScore => $this->scorer->score( $report, $profile ), $this->all() );
	}
}
