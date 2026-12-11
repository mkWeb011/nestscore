<?php
/**
 * Result count + grid of cards + pagination.
 *
 * @var array{cards: list<string>, total: int, page: int, total_pages: int} $vars
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>
<p class="nestscore-results__count" role="status">
	<?php
	/* translators: %d: number of listings found. */
	echo esc_html( sprintf( _n( '%d listing found', '%d listings found', $vars['total'], 'nestscore' ), $vars['total'] ) );
	?>
</p>

<?php if ( array() === $vars['cards'] ) : ?>
	<p class="nestscore-results__empty"><?php esc_html_e( 'No listings match these filters. Try a wider price range.', 'nestscore' ); ?></p>
<?php else : ?>
	<div class="nestscore-grid">
		<?php
		foreach ( $vars['cards'] as $nestscore_card ) {
			echo wp_kses( $nestscore_card, \NestScore\Support\AllowedHtml::markup() );
		}
		?>
	</div>
<?php endif; ?>

<?php if ( $vars['total_pages'] > 1 ) : ?>
	<nav class="nestscore-pagination" aria-label="<?php esc_attr_e( 'Listing pages', 'nestscore' ); ?>">
		<?php for ( $nestscore_page = 1; $nestscore_page <= $vars['total_pages']; $nestscore_page++ ) : ?>
			<button type="submit" name="nestscore_page" value="<?php echo esc_attr( (string) $nestscore_page ); ?>" class="<?php echo esc_attr( $nestscore_page === $vars['page'] ? 'nestscore-pagination__page is-current' : 'nestscore-pagination__page' ); ?>"<?php if ( $nestscore_page === $vars['page'] ) : ?> aria-current="page"<?php endif; ?> form="nestscore-filters">
				<?php echo esc_html( (string) $nestscore_page ); ?>
			</button>
		<?php endfor; ?>
	</nav>
<?php endif; ?>
