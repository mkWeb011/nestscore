<?php
/**
 * NestScore > Settings screen.
 *
 * @var array<string, mixed> $vars
 */

declare(strict_types=1);

use NestScore\Domain\Language;
use NestScore\Support\Settings;

defined( 'ABSPATH' ) || exit;

/** @var Settings $nestscore_settings */
$nestscore_settings = $vars['settings'];
$nestscore_option   = $vars['option'];
$nestscore_name     = static fn ( string $field ): string => $nestscore_option . '[' . $field . ']';
?>
<div class="wrap">
	<h1><?php esc_html_e( 'NestScore settings', 'nestscore' ); ?></h1>

	<form method="post" action="options.php">
		<?php settings_fields( $vars['group'] ); // Nonce + option group: the Settings API checks them on save. ?>

		<h2><?php esc_html_e( 'Location data', 'nestscore' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Location services', 'nestscore' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $nestscore_name( 'external_services' ) ); ?>" value="1" <?php checked( $nestscore_settings->external_services ); ?>>
						<?php esc_html_e( 'Allow NestScore to use external location services', 'nestscore' ); ?>
					</label>
					<p class="description">
						<?php esc_html_e( 'When a listing is saved, its address is sent to OpenStreetMap Nominatim (to find it on the map) and its coordinates to the Overpass API (to find places nearby). With an openrouteservice key, coordinates are also sent there for walking times. Visitors\' browsers load map tiles from the tile server below. Nothing is sent while this is off.', 'nestscore' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="nestscore-email"><?php esc_html_e( 'Contact e-mail', 'nestscore' ); ?></label></th>
				<td>
					<input id="nestscore-email" type="email" class="regular-text" name="<?php echo esc_attr( $nestscore_name( 'contact_email' ) ); ?>" value="<?php echo esc_attr( $nestscore_settings->contact_email ); ?>">
					<p class="description"><?php esc_html_e( 'Sent in the User-Agent to Nominatim/Overpass, as their usage policy requires. Empty = admin e-mail.', 'nestscore' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="nestscore-country"><?php esc_html_e( 'Country code', 'nestscore' ); ?></label></th>
				<td>
					<input id="nestscore-country" type="text" maxlength="2" class="small-text" name="<?php echo esc_attr( $nestscore_name( 'country_code' ) ); ?>" value="<?php echo esc_attr( $nestscore_settings->country_code ); ?>">
					<p class="description"><?php esc_html_e( 'Two letters (rs, hr, de…). Limits geocoding to one country.', 'nestscore' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="nestscore-radius"><?php esc_html_e( 'Search radius (m)', 'nestscore' ); ?></label></th>
				<td><input id="nestscore-radius" type="number" min="300" max="2000" step="50" name="<?php echo esc_attr( $nestscore_name( 'search_radius' ) ); ?>" value="<?php echo esc_attr( (string) $nestscore_settings->search_radius ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="nestscore-ors"><?php esc_html_e( 'openrouteservice API key', 'nestscore' ); ?></label></th>
				<td>
					<input id="nestscore-ors" type="password" autocomplete="off" class="regular-text" name="<?php echo esc_attr( $nestscore_name( 'ors_api_key' ) ); ?>" value="<?php echo esc_attr( $nestscore_settings->ors_api_key ); ?>">
					<p class="description">
						<?php
						printf(
							/* translators: %s: link to openrouteservice.org sign-up. */
							esc_html__( 'Optional. Free key from %s for real walking routes. Without a key, walking times are straight-line estimates (marked with ~).', 'nestscore' ),
							'<a href="https://openrouteservice.org/dev/#/signup" target="_blank" rel="noopener noreferrer">openrouteservice.org</a>'
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="nestscore-tiles"><?php esc_html_e( 'Map tile server', 'nestscore' ); ?></label></th>
				<td>
					<input id="nestscore-tiles" type="url" class="large-text code" name="<?php echo esc_attr( $nestscore_name( 'tile_url' ) ); ?>" value="<?php echo esc_attr( $nestscore_settings->tile_url ); ?>">
					<p class="description"><?php esc_html_e( 'HTTPS URL with {z}, {x} and {y}. The OpenStreetMap default is fine for small sites; busy sites should use a tile provider of their choice (see the OSM tile usage policy).', 'nestscore' ); ?></p>
					<input type="text" class="regular-text" aria-label="<?php esc_attr_e( 'Map attribution', 'nestscore' ); ?>" name="<?php echo esc_attr( $nestscore_name( 'tile_attribution' ) ); ?>" value="<?php echo esc_attr( $nestscore_settings->tile_attribution ); ?>">
					<p class="description"><?php esc_html_e( 'Attribution shown on the map, as the tile provider requires.', 'nestscore' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="nestscore-cache"><?php esc_html_e( 'Refresh scores after (days)', 'nestscore' ); ?></label></th>
				<td><input id="nestscore-cache" type="number" min="1" max="365" name="<?php echo esc_attr( $nestscore_name( 'cache_days' ) ); ?>" value="<?php echo esc_attr( (string) $nestscore_settings->cache_days ); ?>"></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'AI (ListingAI)', 'nestscore' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'AI mode', 'nestscore' ); ?></th>
				<td>
					<fieldset>
						<label><input type="radio" name="<?php echo esc_attr( $nestscore_name( 'ai_mode' ) ); ?>" value="<?php echo esc_attr( Settings::AI_MODE_WP ); ?>" <?php checked( $nestscore_settings->ai_mode, Settings::AI_MODE_WP ); ?>> <?php esc_html_e( 'WordPress AI Client (Settings › Connectors)', 'nestscore' ); ?></label><br>
						<label><input type="radio" name="<?php echo esc_attr( $nestscore_name( 'ai_mode' ) ); ?>" value="<?php echo esc_attr( Settings::AI_MODE_DEMO ); ?>" <?php checked( $nestscore_settings->ai_mode, Settings::AI_MODE_DEMO ); ?>> <?php esc_html_e( 'Demo (offline, no AI provider needed)', 'nestscore' ); ?></label><br>
						<label><input type="radio" name="<?php echo esc_attr( $nestscore_name( 'ai_mode' ) ); ?>" value="<?php echo esc_attr( Settings::AI_MODE_OFF ); ?>" <?php checked( $nestscore_settings->ai_mode, Settings::AI_MODE_OFF ); ?>> <?php esc_html_e( 'Off', 'nestscore' ); ?></label>
					</fieldset>
					<p class="description">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: provider name, 2: yes/no, 3: yes/no */
								__( 'Active provider: %1$s · AI Client in core: %2$s · Abilities API: %3$s', 'nestscore' ),
								$vars['ai_provider'] . ( $vars['ai_available'] ? '' : ' (' . __( 'not available', 'nestscore' ) . ')' ),
								$vars['ai_client'] ? __( 'yes', 'nestscore' ) : __( 'no', 'nestscore' ),
								$vars['abilities'] ? __( 'yes', 'nestscore' ) : __( 'no', 'nestscore' )
							)
						);
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Description languages', 'nestscore' ); ?></th>
				<td>
					<?php foreach ( Language::cases() as $nestscore_language ) : ?>
						<label style="margin-right:1em">
							<input type="checkbox" name="<?php echo esc_attr( $nestscore_name( 'languages' ) ); ?>[]" value="<?php echo esc_attr( $nestscore_language->value ); ?>" <?php checked( in_array( $nestscore_language->value, $nestscore_settings->languages, true ) ); ?>>
							<?php echo esc_html( $nestscore_language->label() ); ?>
						</label>
					<?php endforeach; ?>
				</td>
			</tr>
		</table>

		<?php
		/**
		 * Lets add-ons print their own settings sections inside this form.
		 *
		 * @param Settings $nestscore_settings Current settings.
		 */
		do_action( 'nestscore_settings_sections', $nestscore_settings );
		?>

		<?php submit_button(); ?>
	</form>
</div>
