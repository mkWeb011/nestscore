<?php

declare(strict_types=1);

namespace NestScore\Tests\Unit;

use PHPUnit\Framework\TestCase;
use NestScore\Domain\PropertyQuery;
use NestScore\Rendering\CardRenderer;
use NestScore\Rest\PropertyTransformer;
use NestScore\Support\Formatter;
use NestScore\Support\PluginContext;
use NestScore\Support\Settings;
use NestScore\Support\View;
use NestScore\Tests\Fakes\InMemoryPropertyRepository;
use NestScore\Tests\Fakes\PropertyFactory;
use NestScore\WordPress\PropertyMapper;
use NestScore\WordPress\MetaListingSource;
use NestScore\WordPress\PropertyMeta;

final class SupportTest extends TestCase {

	public function test_settings_are_sanitized(): void {
		$settings = Settings::from_array(
			array(
				'contact_email' => 'not-an-email',
				'country_code'  => 'SRB',
				'search_radius' => '99999',
				'ai_mode'       => 'skynet',
				'cache_days'    => '0',
				'languages'     => array( 'de', 'xx' ),
			)
		);

		$this->assertSame( '', $settings->contact_email );
		$this->assertSame( 'rs', $settings->country_code );
		$this->assertSame( 2000, $settings->search_radius );
		$this->assertSame( Settings::AI_MODE_WP, $settings->ai_mode );
		$this->assertSame( 1, $settings->cache_days );
		$this->assertSame( array( 'de' ), $settings->languages );
	}

	public function test_formatter(): void {
		$this->assertSame( '185.000 €', Formatter::price( 185000 ) );
		$this->assertSame( '—', Formatter::price( null ) );
		$this->assertSame( '54,5 m²', Formatter::area( 54.5 ) );
		$this->assertSame( '60 m²', Formatter::area( 60.0 ) );
		$this->assertSame( '2,5', Formatter::number( 2.5 ) );
	}

	public function test_mapper_converts_raw_meta_strings(): void {
		$property = ( new PropertyMapper() )->map(
			id: 5,
			title: 'Kuća u Zemunu',
			url: 'https://example.test/kuca',
			status: 'publish',
			meta: array(
				PropertyMeta::TYPE     => 'house',
				PropertyMeta::PURPOSE  => 'rent',
				PropertyMeta::PRICE    => '1200',
				PropertyMeta::AREA     => '0',     // 0 = unknown.
				PropertyMeta::LAT      => '0',     // 0,0 = not geocoded.
				PropertyMeta::LNG      => '0',
				PropertyMeta::LOCATION => '{"radius":800,"calculated_at":"2026-11-01T00:00:00+00:00","walk_source":"estimate","counts":{"school":2},"places":{"school":[{"amenity":"school","name":"OŠ Njegoš","lat":44.8,"lng":20.4,"distance":350,"walk_minutes":5.6}]}}',
				'nestscore_desc_sr'    => 'Opis',
			),
			city: 'Beograd'
		);

		$this->assertSame( 'house', $property->type->value );
		$this->assertSame( 'rent', $property->purpose->value );
		$this->assertSame( 1200, $property->price );
		$this->assertNull( $property->area );
		$this->assertNull( $property->coordinates );
		$this->assertSame( 'OŠ Njegoš', $property->location?->nearest( \NestScore\Domain\Amenity::School )?->name );
		$this->assertSame( 6, $property->location?->nearest( \NestScore\Domain\Amenity::School )?->rounded_minutes() );
		$this->assertSame( array( 'sr' => 'Opis' ), $property->descriptions );
	}

	public function test_transformer_and_card_template_escape_user_content(): void {
		$repository = ( new InMemoryPropertyRepository() )
			->add( PropertyFactory::make( id: 1, title: 'Stan <script>alert(1)</script>' ) )
			->add( PropertyFactory::make( id: 2, title: 'Drugi stan' ) );

		$context  = new PluginContext( dirname( __DIR__, 2 ) . '/nestscore.php', '1.0.0' );
		$renderer = new CardRenderer( new View( $context ), new PropertyTransformer( new \NestScore\Geo\ScoreProfiles( new \NestScore\Geo\LocationScorer() ) ) );
		$html     = $renderer->render_list( $repository->search( new PropertyQuery() ) );

		$this->assertStringContainsString( '2 listings found', $html );
		$this->assertStringContainsString( '185.000 €', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertSame( 2, substr_count( $html, '<article class="nestscore-card">' ) );
	}

	public function test_meta_listing_source_parses_theme_numbers_and_coordinates(): void {
		$this->assertSame( 189000.0, MetaListingSource::number( '189.000' ) );
		$this->assertSame( 189000.0, MetaListingSource::number( '€ 189 000' ) );
		$this->assertSame( 1250.5, MetaListingSource::number( '1,250.50' ) );
		$this->assertSame( 4299.0, MetaListingSource::number( '4.299,00' ) );
		$this->assertSame( 2.5, MetaListingSource::number( '2.5' ) );
		$this->assertNull( MetaListingSource::number( 'na upit' ) );
		$this->assertNull( MetaListingSource::number( '0' ) );
		$this->assertEqualsWithDelta( 20.4612, MetaListingSource::split_coordinates( '44.8125,20.4612,15' )?->lng, 0.0001 );
		$this->assertNull( MetaListingSource::split_coordinates( '' ) );
	}

	public function test_tile_url_and_routing_key_validation(): void {
		$this->assertTrue( Settings::is_valid_tile_url( 'https://tile.openstreetmap.org/{z}/{x}/{y}.png' ) );
		$this->assertTrue( Settings::is_valid_tile_url( 'https://{s}.tiles.example.com/{z}/{x}/{y}{r}.png?key=abc' ) );
		$this->assertFalse( Settings::is_valid_tile_url( 'http://tile.openstreetmap.org/{z}/{x}/{y}.png' ) ); // No mixed content.
		$this->assertFalse( Settings::is_valid_tile_url( 'https://example.com/tiles.png' ) );

		$settings = Settings::from_array(
			array(
				'ors_api_key'       => 'bad key with spaces',
				'external_services' => '1',
				'tile_url'          => 'javascript:alert(1)//{z}{x}{y}',
			)
		);

		$this->assertSame( '', $settings->ors_api_key );
		$this->assertFalse( $settings->has_routing() );
		$this->assertTrue( $settings->external_services );
		$this->assertSame( Settings::DEFAULT_TILE_URL, $settings->tile_url );
		$this->assertFalse( ( new Settings() )->external_services ); // Off until the owner agrees.
	}

	/**
	 * Regression: after renaming, index.js still registered "nestscore/neighborhood-score"
	 * while block.json said "nestscore/location-score". PHP tests passed; the editor showed
	 * "Your site doesn't include support for this block". The names must always match.
	 */
	public function test_every_editor_script_registers_the_name_from_block_json(): void {
		$blocks = glob( dirname( __DIR__, 2 ) . '/blocks/*/block.json' );

		$this->assertGreaterThan( 2, count( (array) $blocks ) );

		foreach ( $blocks as $file ) {
			$name = json_decode( (string) file_get_contents( $file ), true )['name'];
			$js   = (string) file_get_contents( dirname( $file ) . '/index.js' );

			preg_match_all( "/registerBlockType\\(\\s*'([^']+)'/", $js, $found );

			$this->assertSame( array( $name ), $found[1], basename( dirname( $file ) ) . '/index.js' );
		}
	}

	public function test_allowed_html_keeps_the_attributes_our_cards_and_pagination_need(): void {
		$tags = \NestScore\Support\AllowedHtml::markup();

		$this->assertTrue( $tags['button']['form'] );
		$this->assertTrue( $tags['button']['value'] );
		$this->assertTrue( $tags['button']['aria-pressed'], 'Pro adds a Compare toggle to cards.' );
		$this->assertTrue( $tags['a']['tabindex'] );
		$this->assertTrue( $tags['img']['loading'] );
		$this->assertTrue( $tags['a']['href'], 'Core post tags are kept.' );
	}
}
