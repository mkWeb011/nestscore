<?php
/**
 * Property map block.
 *
 * @var array<string, mixed> $vars
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>
<div <?php echo wp_kses_data( $vars['wrapper_attributes'] ); ?>>
	<div
		class="nestscore-map__canvas"
		style="height: <?php echo esc_attr( (string) $vars['height'] ); ?>px"
		data-nestscore-map="<?php echo esc_attr( $vars['config_json'] ); ?>"
		role="region"
		aria-label="<?php echo esc_attr( $vars['has_places'] ? __( 'Map of the listing and places nearby', 'nestscore' ) : __( 'Map of listings', 'nestscore' ) ); ?>"
	>
		<noscript><?php esc_html_e( 'Enable JavaScript to see the map.', 'nestscore' ); ?></noscript>
	</div>
</div>
