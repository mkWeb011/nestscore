<?php

declare(strict_types=1);

namespace NestScore\Admin;

use NestScore\Contracts\HasHooks;
use NestScore\Support\Hooks;
use NestScore\Support\Settings;
use NestScore\WordPress\PropertyPostType;

defined( 'ABSPATH' ) || exit;

/**
 * Asks the site owner to switch location services on.
 *
 * WordPress.org guideline 7: a plugin may not contact external servers without
 * explicit consent. So everything starts OFF, and this notice explains why
 * and links to the switch. It shows only on our own screens and can be
 * dismissed (guideline 11: no nagging across the whole dashboard).
 */
final class ConsentNotice implements HasHooks {

	public const DISMISS_META = 'nestscore_consent_dismissed';

	public function __construct( private readonly Settings $settings ) {}

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'admin_notices', $this->render( ... ) );
		$hooks->action( 'admin_post_nestscore_dismiss_consent', $this->dismiss( ... ) );
	}

	public function render(): void {
		if ( $this->settings->external_services || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( null === $screen || PropertyPostType::NAME !== $screen->post_type || get_user_meta( get_current_user_id(), self::DISMISS_META, true ) ) {
			return;
		}

		$settings_url = admin_url( 'edit.php?post_type=' . PropertyPostType::NAME . '&page=' . SettingsPage::PAGE_SLUG );
		$dismiss_url  = wp_nonce_url( admin_url( 'admin-post.php?action=nestscore_dismiss_consent' ), 'nestscore_dismiss_consent' );

		printf(
			'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a href="%5$s">%6$s</a></p></div>',
			esc_html__( 'NestScore: location services are off.', 'nestscore' ),
			esc_html__( 'To calculate location scores, NestScore sends listing addresses and coordinates to OpenStreetMap services (Nominatim, Overpass). Nothing is sent until you switch this on.', 'nestscore' ),
			esc_url( $settings_url ),
			esc_html__( 'Review and enable', 'nestscore' ),
			esc_url( $dismiss_url ),
			esc_html__( 'Dismiss', 'nestscore' )
		);
	}

	public function dismiss(): void {
		check_admin_referer( 'nestscore_dismiss_consent' );

		if ( current_user_can( 'manage_options' ) ) {
			update_user_meta( get_current_user_id(), self::DISMISS_META, 1 );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}
