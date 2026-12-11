<?php

declare(strict_types=1);

namespace NestScore\Blocks;

use NestScore\Ai\ListingWriter;
use NestScore\Contracts\HasHooks;
use NestScore\Domain\Language;
use NestScore\Domain\ListingPurpose;
use NestScore\Domain\PropertyType;
use NestScore\Support\Hooks;
use NestScore\Support\PluginContext;
use NestScore\Support\Settings;
use NestScore\WordPress\PropertyPostType;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the editor sidebar (listing details + "Refresh score" + "AI description")
 * only on the nestscore_property edit screen.
 */
final class EditorAssets implements HasHooks {

	public const HANDLE = 'nestscore-editor-panel';

	public function __construct(
		private readonly PluginContext $context,
		private readonly Settings $settings,
		private readonly ListingWriter $writer,
	) {}

	public function hooks( Hooks $hooks ): void {
		$hooks->action( 'enqueue_block_editor_assets', $this->enqueue( ... ) );
	}

	public function enqueue(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( null === $screen || PropertyPostType::NAME !== $screen->post_type ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			$this->context->url( 'assets/js/editor-panel.js' ),
			array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-blocks', 'wp-api-fetch', 'wp-i18n', 'wp-notices' ),
			$this->context->version,
			array( 'in_footer' => true )
		);

		// PHP -> JS configuration: one global object, created before the script runs.
		wp_add_inline_script(
			self::HANDLE,
			'window.nestscoreEditor = ' . wp_json_encode( $this->config() ) . ';',
			'before'
		);

		wp_set_script_translations( self::HANDLE, 'nestscore' );

		wp_enqueue_style( self::HANDLE, $this->context->url( 'assets/css/editor-panel.css' ), array(), $this->context->version );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function config(): array {
		$languages = array();

		foreach ( $this->settings->languages as $code ) {
			$language = Language::tryFrom( $code );

			if ( null !== $language ) {
				$languages[] = array(
					'value' => $language->value,
					'label' => $language->label(),
				);
			}
		}

		return array(
			'postType'    => PropertyPostType::NAME,
			'restPath'    => '/nestscore/v1/properties',
			'aiAvailable' => $this->writer->is_available(),
			'aiProvider'  => $this->writer->provider_name(),
			'languages'   => $languages,
			'types'       => self::to_options( PropertyType::options() ),
			'purposes'    => self::to_options( ListingPurpose::options() ),
		);
	}

	/**
	 * @param array<string, string> $map
	 * @return list<array{value: string, label: string}>
	 */
	private static function to_options( array $map ): array {
		$options = array();

		foreach ( $map as $value => $label ) {
			$options[] = array(
				'value' => (string) $value,
				'label' => $label,
			);
		}

		return $options;
	}
}
