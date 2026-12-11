<?php
/**
 * Search block: GET form (works without JS) + results container.
 *
 * @var array<string, mixed> $vars
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$nestscore_prefix  = $vars['prefix'];
$nestscore_filters = $vars['filters'];
$nestscore_value   = static fn ( string $key ): string => isset( $nestscore_filters[ $key ] ) ? (string) $nestscore_filters[ $key ] : '';
?>
<div <?php echo wp_kses_data( $vars['wrapper_attributes'] ); ?>>
	<form id="nestscore-filters" class="<?php echo esc_attr( $vars['show_filters'] ? 'nestscore-filters' : 'nestscore-filters screen-reader-text' ); ?>" method="get" data-nestscore-filters>
		<label class="nestscore-field">
			<span><?php esc_html_e( 'City', 'nestscore' ); ?></span>
			<select name="<?php echo esc_attr( $nestscore_prefix . 'city' ); ?>">
				<option value=""><?php esc_html_e( 'All cities', 'nestscore' ); ?></option>
				<?php foreach ( $vars['cities'] as $nestscore_slug => $nestscore_name ) : ?>
					<option value="<?php echo esc_attr( (string) $nestscore_slug ); ?>" <?php selected( $nestscore_value( 'city' ), (string) $nestscore_slug ); ?>><?php echo esc_html( $nestscore_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>

		<label class="nestscore-field">
			<span><?php esc_html_e( 'Type', 'nestscore' ); ?></span>
			<select name="<?php echo esc_attr( $nestscore_prefix . 'type' ); ?>">
				<option value=""><?php esc_html_e( 'Any type', 'nestscore' ); ?></option>
				<?php foreach ( $vars['types'] as $nestscore_type => $nestscore_label ) : ?>
					<option value="<?php echo esc_attr( $nestscore_type ); ?>" <?php selected( $nestscore_value( 'type' ), $nestscore_type ); ?>><?php echo esc_html( $nestscore_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>

		<label class="nestscore-field">
			<span><?php esc_html_e( 'Purpose', 'nestscore' ); ?></span>
			<select name="<?php echo esc_attr( $nestscore_prefix . 'purpose' ); ?>">
				<option value=""><?php esc_html_e( 'Sale or rent', 'nestscore' ); ?></option>
				<?php foreach ( $vars['purposes'] as $nestscore_purpose => $nestscore_label ) : ?>
					<option value="<?php echo esc_attr( $nestscore_purpose ); ?>" <?php selected( $nestscore_value( 'purpose' ), $nestscore_purpose ); ?>><?php echo esc_html( $nestscore_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>

		<label class="nestscore-field">
			<span><?php esc_html_e( 'Max price (€)', 'nestscore' ); ?></span>
			<input type="number" inputmode="numeric" min="0" step="1000" name="<?php echo esc_attr( $nestscore_prefix . 'max_price' ); ?>" value="<?php echo esc_attr( $nestscore_value( 'max_price' ) ); ?>" placeholder="150000">
		</label>

		<label class="nestscore-field">
			<span><?php esc_html_e( 'Min rooms', 'nestscore' ); ?></span>
			<input type="number" inputmode="decimal" min="0" step="0.5" name="<?php echo esc_attr( $nestscore_prefix . 'min_rooms' ); ?>" value="<?php echo esc_attr( $nestscore_value( 'min_rooms' ) ); ?>" placeholder="2">
		</label>

		<button type="submit" class="nestscore-button"><?php esc_html_e( 'Search', 'nestscore' ); ?></button>
	</form>

	<div class="nestscore-results" data-nestscore-results aria-live="polite">
		<?php echo wp_kses( $vars['results_html'], \NestScore\Support\AllowedHtml::markup() ); ?>
	</div>
</div>
