<?php
/**
 * Tests for the block's style settings in includes/class-coverfold-block.php.
 *
 * @package Coverfold
 */

namespace Coverfold\Tests\Unit;

use Coverfold\Tests\TestCase;
use Coverfold_Block;

/**
 * Block style value tests.
 */
class BlockStyleTest extends TestCase {

	public function test_valid_values_pass() {
		$this->assertSame( '1 / 1', Coverfold_Block::style_value( '1 / 1', 'ratio' ) );
		$this->assertSame( '12px', Coverfold_Block::style_value( 12, 'px' ) );
		$this->assertSame( '0px', Coverfold_Block::style_value( '0', 'px' ) );
		$this->assertSame( '1.25rem', Coverfold_Block::style_value( '1.25rem', 'size' ) );
		$this->assertSame( 'var(--wp--preset--font-size--large)', Coverfold_Block::style_value( 'var(--wp--preset--font-size--large)', 'size' ) );
		$this->assertSame( 'clamp(1.1rem, 1.1rem + ((1vw - 0.2rem) * 0.4), 1.2rem)', Coverfold_Block::style_value( 'clamp(1.1rem, 1.1rem + ((1vw - 0.2rem) * 0.4), 1.2rem)', 'size' ) );
		$this->assertSame( '#a1b2c3', Coverfold_Block::style_value( '#a1b2c3', 'color' ) );
		$this->assertSame( 'rgba(0, 0, 0, 0.5)', Coverfold_Block::style_value( 'rgba(0, 0, 0, 0.5)', 'color' ) );
		$this->assertSame( 'var(--wp--preset--color--primary)', Coverfold_Block::style_value( 'var(--wp--preset--color--primary)', 'color' ) );
	}

	public function test_px_values_are_clamped() {
		$this->assertSame( '200px', Coverfold_Block::style_value( 5000, 'px' ) );
		$this->assertSame( '0px', Coverfold_Block::style_value( -4, 'px' ) );
		$this->assertNull( Coverfold_Block::style_value( '10px; color:red', 'px' ) );
	}

	public function test_css_injection_is_rejected() {
		$bad = array(
			array( 'red;}body{display:none', 'color' ),
			array( '#fff;background:url(x)', 'color' ),
			array( 'url(javascript:alert(1))', 'color' ),
			array( '"><script>alert(1)</script>', 'color' ),
			array( 'expression(alert(1))', 'size' ),
			array( 'clamp(1rem;x:y)', 'size' ),
			array( '1rem}body{x', 'size' ),
			array( '1 / 1; x', 'ratio' ),
			array( '2 / 1', 'ratio' ),
			array( array( 'red' ), 'color' ),
		);
		foreach ( $bad as $case ) {
			$this->assertNull( Coverfold_Block::style_value( $case[0], $case[1] ), self::describe( $case ) );
		}
	}

	public function test_style_properties_skip_empty_and_invalid() {
		$css = Coverfold_Block::style_properties(
			array(
				'cardRadius'             => 8,
				'titleColor'             => 'red;}body{x',
				'filterActiveBackground' => '#123456',
				'coverRatio'             => '',
				'unknown'                => '#000',
			)
		);
		$this->assertSame( '--coverfold-radius:8px;--coverfold-accent:#123456;', $css );
	}

	/**
	 * Message for a failed assertion (WordPress isn't loaded in unit tests).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function describe( $value ) {
		return (string) json_encode( $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- WordPress isn't loaded in unit tests.
	}
}
