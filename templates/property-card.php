<?php
/**
 * One listing card.
 *
 * @var array<string, mixed> $vars ['property' => PropertyTransformer::to_array()]
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$nestscore_property = $vars['property'];
$nestscore_score    = $nestscore_property['location_score'];
?>
<article class="nestscore-card">
	<a class="nestscore-card__media" href="<?php echo esc_url( $nestscore_property['url'] ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( ! empty( $nestscore_property['image'] ) ) : ?>
			<img src="<?php echo esc_url( $nestscore_property['image'] ); ?>" alt="" loading="lazy" decoding="async">
		<?php else : ?>
			<span class="nestscore-card__placeholder"></span>
		<?php endif; ?>
		<span class="nestscore-badge nestscore-badge--<?php echo esc_attr( $nestscore_property['purpose']['value'] ); ?>"><?php echo esc_html( $nestscore_property['purpose']['label'] ); ?></span>
		<?php if ( null !== $nestscore_score ) : ?>
			<span class="nestscore-card__score nestscore-grade--<?php echo esc_attr( strtolower( $nestscore_score['grade'] ) ); ?>" title="<?php esc_attr_e( 'Location score', 'nestscore' ); ?>">
				<?php echo esc_html( (string) $nestscore_score['total'] ); ?>
			</span>
		<?php endif; ?>
	</a>

	<div class="nestscore-card__body">
		<p class="nestscore-card__price"><?php echo esc_html( $nestscore_property['price_formatted'] ); ?></p>
		<h3 class="nestscore-card__title">
			<a href="<?php echo esc_url( $nestscore_property['url'] ); ?>"><?php echo esc_html( $nestscore_property['title'] ); ?></a>
		</h3>
		<?php if ( '' !== $nestscore_property['city'] ) : ?>
			<p class="nestscore-card__location"><?php echo esc_html( trim( $nestscore_property['address'] . ', ' . $nestscore_property['city'], ', ' ) ); ?></p>
		<?php endif; ?>

		<ul class="nestscore-card__facts">
			<li><?php echo esc_html( $nestscore_property['type']['label'] ); ?></li>
			<li><?php echo esc_html( $nestscore_property['area_formatted'] ); ?></li>
			<?php if ( null !== $nestscore_property['rooms'] ) : ?>
				<li>
					<?php
					/* translators: %s: number of rooms, e.g. 2.5 */
					echo esc_html( sprintf( _n( '%s room', '%s rooms', 1.0 === (float) $nestscore_property['rooms'] ? 1 : 2, 'nestscore' ), $nestscore_property['rooms_formatted'] ) );
					?>
				</li>
			<?php endif; ?>
		</ul>
		<?php
		/**
		 * Lets add-ons add actions under a card (e.g. "Compare").
		 *
		 * @param array<string, mixed> $nestscore_property Listing as returned by PropertyTransformer::to_array().
		 */
		do_action( 'nestscore_card_footer', $nestscore_property );
		?>
	</div>
</article>
