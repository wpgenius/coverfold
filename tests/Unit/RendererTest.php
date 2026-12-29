<?php
/**
 * Tests for includes/class-coverfold-renderer.php.
 *
 * @package Coverfold
 */

namespace Coverfold\Tests\Unit;

use Brain\Monkey\Functions;
use Coverfold\Tests\TestCase;
use Coverfold_Renderer;

/**
 * Renderer tests.
 */
class RendererTest extends TestCase {

	public function test_album_data_survives_quotes_and_entities_in_captions() {
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		$items = array(
			array(
				'caption' => '<p>He said &quot;hi&quot; &amp; left</p>',
				'alt'     => 'Type &quot; or " here, Bob\'s',
			),
		);

		$json      = Coverfold_Renderer::json_for_attribute( $items );
		$attribute = htmlspecialchars( $json, ENT_QUOTES, 'UTF-8', false );

		// What the browser reads back from the attribute.
		$this->assertSame( $items, json_decode( html_entity_decode( $attribute, ENT_QUOTES | ENT_HTML5 ), true ) );
		$this->assertStringNotContainsString( '&', $json );
	}
}
