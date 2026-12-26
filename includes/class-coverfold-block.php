<?php
/**
 * Coverfold Albums block.
 *
 * @package Coverfold
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the coverfold/album-grid block (server-rendered).
 */
class Coverfold_Block {

	/**
	 * Block attribute name => renderer argument name.
	 *
	 * @var string[]
	 */
	const ATTRIBUTE_MAP = array(
		'categories'           => 'categories',
		'number'               => 'number',
		'perPage'              => 'per_page',
		'orderby'              => 'orderby',
		'order'                => 'order',
		'columns'              => 'columns',
		'columnsTablet'        => 'columns_tablet',
		'columnsMobile'        => 'columns_mobile',
		'gap'                  => 'gap',
		'hover'                => 'hover',
		'showTitle'            => 'show_title',
		'titleTag'             => 'title_tag',
		'titleAlign'           => 'title_align',
		'showCount'            => 'show_count',
		'filters'              => 'filters',
		'filterAll'            => 'filter_all',
		'allLabel'             => 'all_label',
		'filterAlign'          => 'filter_align',
		'filterOrder'          => 'filter_order',
		'videos'               => 'videos',
		'thumbnails'           => 'thumbnails',
		'hideThumbsFullscreen' => 'hide_thumbs_fullscreen',
		'zoom'                 => 'zoom',
		'fullscreen'           => 'fullscreen',
		'slideshow'            => 'slideshow',
		'slideshowAutostart'   => 'slideshow_autostart',
		'captions'             => 'captions',
		'download'             => 'download',
	);

	/**
	 * Style attribute name => array( CSS custom property, value type ).
	 * The stylesheet reads each property with today's look as the fallback.
	 *
	 * @var array[]
	 */
	const STYLE_MAP = array(
		'coverRatio'             => array( '--coverfold-ratio', 'ratio' ),
		'cardRadius'             => array( '--coverfold-radius', 'px' ),
		'cardPadding'            => array( '--coverfold-card-padding', 'px' ),
		'cardBorderWidth'        => array( '--coverfold-card-border-width', 'px' ),
		'cardBorderColor'        => array( '--coverfold-card-border-color', 'color' ),
		'titleColor'             => array( '--coverfold-title-color', 'color' ),
		'titleFontSize'          => array( '--coverfold-title-size', 'size' ),
		'titleSpacing'           => array( '--coverfold-title-spacing', 'px' ),
		'filterFontSize'         => array( '--coverfold-filter-size', 'size' ),
		'filterColor'            => array( '--coverfold-filter-color', 'color' ),
		'filterBackground'       => array( '--coverfold-filter-bg', 'color' ),
		'filterHoverColor'       => array( '--coverfold-filter-hover-color', 'color' ),
		'filterHoverBackground'  => array( '--coverfold-filter-hover-bg', 'color' ),
		'filterActiveColor'      => array( '--coverfold-accent-text', 'color' ),
		'filterActiveBackground' => array( '--coverfold-accent', 'color' ),
		'filterBorderColor'      => array( '--coverfold-filter-border-color', 'color' ),
		'filterBorderWidth'      => array( '--coverfold-filter-border-width', 'px' ),
		'filterRadius'           => array( '--coverfold-filter-radius', 'px' ),
		'filterPaddingY'         => array( '--coverfold-filter-padding-y', 'px' ),
		'filterPaddingX'         => array( '--coverfold-filter-padding-x', 'px' ),
		'filtersSpacing'         => array( '--coverfold-filters-spacing', 'px' ),
	);

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the block from block.json.
	 */
	public static function register() {
		$block = register_block_type(
			COVERFOLD_PATH . 'blocks/album-grid',
			array( 'render_callback' => array( __CLASS__, 'render' ) )
		);

		if ( $block && ! empty( $block->editor_script_handles ) ) {
			foreach ( $block->editor_script_handles as $handle ) {
				wp_set_script_translations( $handle, 'coverfold' );
			}
		}
	}

	/**
	 * Render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$args = array();
		foreach ( self::ATTRIBUTE_MAP as $attribute => $arg ) {
			if ( isset( $attributes[ $attribute ] ) ) {
				$args[ $arg ] = $attributes[ $attribute ];
			}
		}

		$html = Coverfold_Renderer::render( $args );
		if ( '' === $html ) {
			return '';
		}

		$styles = self::style_properties( $attributes );
		$extra  = array();
		if ( $styles ) {
			$extra['style'] = $styles;
		}
		if ( ! empty( $attributes['titleColor'] ) && self::style_value( $attributes['titleColor'], 'color' ) ) {
			// Titles keep the theme's heading colour unless one is chosen.
			$extra['class'] = 'has-coverfold-title-color';
		}

		return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes( $extra ), $html );
	}

	/**
	 * CSS custom properties for the block's style settings.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Declarations such as "--coverfold-radius:8px;", or ''.
	 */
	public static function style_properties( array $attributes ) {
		$css = '';
		foreach ( self::STYLE_MAP as $attribute => $config ) {
			if ( ! isset( $attributes[ $attribute ] ) || '' === $attributes[ $attribute ] ) {
				continue;
			}
			$value = self::style_value( $attributes[ $attribute ], $config[1] );
			if ( null !== $value ) {
				$css .= $config[0] . ':' . $value . ';';
			}
		}
		return $css;
	}

	/**
	 * Validate one style value. Only characters a CSS value needs get through,
	 * never ; { } : quotes or angle brackets.
	 *
	 * @param mixed  $value Raw attribute value.
	 * @param string $type  ratio, px, size or color.
	 * @return string|null Safe CSS value, or null when invalid.
	 */
	public static function style_value( $value, $type ) {
		if ( 'px' === $type ) {
			return is_numeric( $value ) ? max( 0, min( 200, (int) $value ) ) . 'px' : null;
		}
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = trim( $value );
		switch ( $type ) {
			case 'ratio':
				return in_array( $value, array( '1 / 1', '4 / 3', '3 / 2', '16 / 9', '3 / 4' ), true ) ? $value : null;
			case 'size':
				// A length, a theme font-size preset, or a theme's fluid clamp().
				if ( preg_match( '/^\d+(\.\d+)?(px|em|rem|%|vw|vh)$/', $value )
					|| preg_match( '/^var\(--wp--preset--font-size--[a-z0-9-]+\)$/', $value )
					|| preg_match( '/^clamp\([0-9a-z.,%()\s+*\/-]+\)$/', $value ) ) {
					return $value;
				}
				return null;
			case 'color':
				if ( preg_match( '/^#([0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value )
					|| preg_match( '/^(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\)$/', $value )
					|| preg_match( '/^var\(--wp--preset--color--[a-z0-9-]+\)$/', $value ) ) {
					return $value;
				}
				return null;
		}
		return null;
	}
}
