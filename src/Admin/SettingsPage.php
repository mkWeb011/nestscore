<?php

declare(strict_types=1);

namespace NestScore\Admin;

use NestScore\Ai\ListingWriter;
use NestScore\Contracts\HasHooks;
use NestScore\Support\Hooks;
use NestScore\Support\Settings;
use NestScore\Support\View;
use NestScore\WordPress\PropertyPostType;

defined( 'ABSPATH' ) || exit;

/**
 * NestScore > Settings, built on the Settings API.
 *
 * The Settings API gives us for free: the nonce, the capability check,
 * saving to wp_options and the "Settings saved." notice. We only provide the
 * fields and ONE sanitize callback: Settings::from_array().
 */
final class SettingsPage implements HasHooks {

	public const PAGE_SLUG = 'nestscore-settings';
	public const GROUP     = 'nestscore';

	public function __construct(
		private readonly View $view,
		private readonly Settings $settings,
		private readonly ListingWriter $writer,
	) {}

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'admin_menu', $this->add_menu( ... ) );
		$hooks->action( 'admin_init', $this->register_setting( ... ) );
	}

	public function add_menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . PropertyPostType::NAME,
			__( 'NestScore settings', 'nestscore' ),
			__( 'Settings', 'nestscore' ),
			'manage_options',
			self::PAGE_SLUG,
			$this->render( ... )
		);
	}

	public function register_setting(): void {
		register_setting(
			self::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'default'           => ( new Settings() )->to_array(),
				'sanitize_callback' => static fn ( mixed $input ): array => Settings::from_array( is_array( $input ) ? $input : array() )->to_array(),
			)
		);
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$this->view->display(
			'admin/settings',
			array(
				'option'       => Settings::OPTION,
				'group'        => self::GROUP,
				'settings'     => $this->settings,
				'ai_available' => $this->writer->is_available(),
				'ai_provider'  => $this->writer->provider_name(),
				'ai_client'    => function_exists( 'wp_ai_client_prompt' ),
				'abilities'    => function_exists( 'wp_register_ability' ),
			)
		);
	}
}
