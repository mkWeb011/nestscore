<?php
/**
 * Location score box.
 *
 * @var array<string, mixed> $vars
 */

declare(strict_types=1);

use NestScore\Domain\LocationScore;

defined( 'ABSPATH' ) || exit;

/** @var LocationScore $nestscore_score */
$nestscore_score = $vars['score'];
?>
<section <?php echo wp_kses_data( $vars['wrapper_attributes'] ); ?>
	<?php if ( $vars['switcher'] ) : ?>
		data-nestscore-profiles="<?php echo esc_attr( $vars['profiles_json'] ); ?>"
	<?php endif; ?>
>
	<header class="nestscore-score__header">
		<div class="nestscore-score__dial" style="--nestscore-score: <?php echo esc_attr( (string) $nestscore_score->total ); ?>">
			<span class="nestscore-score__total" data-nestscore-total><?php echo esc_html( (string) $nestscore_score->total ); ?></span>
			<span class="nestscore-score__max">/100</span>
		</div>
		<div>
			<h3 class="nestscore-score__title"><?php esc_html_e( 'Location score', 'nestscore' ); ?></h3>
			<p class="nestscore-score__meta">
				<?php
				printf(
					/* translators: 1: grade letter A-E, 2: radius in meters. */
					esc_html__( 'Grade %1$s · within %2$d m', 'nestscore' ),
					'<strong data-nestscore-grade>' . esc_html( $nestscore_score->grade() ) . '</strong>',
					(int) $vars['radius']
				);
				?>
			</p>
		</div>
	</header>

	<?php if ( $vars['switcher'] ) : ?>
		<div class="nestscore-score__profiles" role="group" aria-label="<?php esc_attr_e( 'Score for', 'nestscore' ); ?>" data-nestscore-switcher hidden></div>
	<?php endif; ?>

	<?php if ( $vars['show_details'] ) : ?>
		<ul class="nestscore-score__rows">
			<?php foreach ( $vars['rows'] as $nestscore_row ) : ?>
				<li class="nestscore-score__row" data-amenity="<?php echo esc_attr( $nestscore_row['amenity'] ); ?>">
					<span class="nestscore-score__label">
						<span class="nestscore-score__swatch" style="background: <?php echo esc_attr( $nestscore_row['color'] ); ?>"></span>
						<?php echo esc_html( $nestscore_row['label'] ); ?>
					</span>
					<span class="nestscore-score__bar" aria-hidden="true"><span style="width: <?php echo esc_attr( (string) $nestscore_row['score'] ); ?>%"></span></span>
					<span class="nestscore-score__place">
						<?php if ( null !== $nestscore_row['place'] ) : ?>
							<span class="nestscore-score__name"><?php echo esc_html( $nestscore_row['place'] ); ?></span>
							<span class="nestscore-score__minutes">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: "~" when estimated, 2: minutes on foot. */
										__( '%1$s%2$d min walk', 'nestscore' ),
										$vars['estimated'] ? '~' : '',
										(int) $nestscore_row['minutes']
									)
								);
								?>
							</span>
						<?php else : ?>
							<span class="nestscore-score__none"><?php esc_html_e( 'None nearby', 'nestscore' ); ?></span>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="nestscore-score__source">
			<?php
			echo esc_html(
				$vars['estimated']
					? __( 'Walking times are straight-line estimates. Places: © OpenStreetMap contributors.', 'nestscore' )
					: __( 'Walking times: openrouteservice.org. Places: © OpenStreetMap contributors.', 'nestscore' )
			);
			?>
		</p>
	<?php endif; ?>
</section>
