<?php

declare(strict_types=1);

namespace NestScore\Support;

defined( 'ABSPATH' ) || exit;

/**
 * The HTML our own templates produce, for escaping pre-rendered fragments at output.
 *
 * Listing cards and result lists are rendered once (also for the REST API) and printed
 * later. WordPress.org asks to escape at the moment of output even when the fragment
 * was built from escaped values, so we run it through wp_kses() with the post tags
 * plus the few attributes our cards and pagination use (form, tabindex).
 */
final class AllowedHtml {

	/** @return array<string, array<string, bool>> */
	public static function markup(): array {
		$tags = wp_kses_allowed_html( 'post' );

		$tags['a']      = array_merge( $tags['a'] ?? array(), array( 'tabindex' => true ) );
		$tags['img']    = array_merge( $tags['img'] ?? array(), array( 'loading' => true, 'decoding' => true ) );
		$tags['button'] = array_merge(
			$tags['button'] ?? array(),
			array(
				'type'         => true,
				'name'         => true,
				'value'        => true,
				'form'         => true,
				'class'        => true,
				'aria-pressed' => true, // NestScore Pro's "Compare" toggle in the card footer.
			)
		);

		/**
		 * Lets add-ons allow extra markup they print into listing cards (nestscore_card_footer).
		 *
		 * @param array<string, array<string, bool>> $tags
		 */
		return (array) apply_filters( 'nestscore_allowed_html', $tags );
	}
}
