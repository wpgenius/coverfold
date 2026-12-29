<?php
/**
 * Shared album grid renderer (block, Elementor widget and shortcode).
 *
 * @package Coverfold
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders the album grid markup.
 */
class Coverfold_Renderer {

	/**
	 * Counter for unique grid IDs.
	 *
	 * @var int
	 */
	private static $instance = 0;

	/**
	 * Default render arguments.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'categories'             => array(),
			'include'                => array(),
			'number'                 => -1,
			'per_page'               => 0,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'columns'                => 3,
			'columns_tablet'         => 2,
			'columns_mobile'         => 1,
			'gap'                    => 20,
			'image_size'             => Coverfold_Post_Type::IMAGE_SIZE,
			'hover'                  => 'zoom',
			'show_title'             => true,
			'title_tag'              => 'h3',
			'title_align'            => 'center',
			'show_count'             => false,
			'filters'                => false,
			'filter_all'             => true,
			'all_label'              => '',
			'filter_align'           => 'center',
			'filter_order'           => 'name',
			'videos'                 => true,
			'thumbnails'             => true,
			'hide_thumbs_fullscreen' => false,
			'zoom'                   => true,
			'fullscreen'             => true,
			'slideshow'              => true,
			'slideshow_autostart'    => false,
			'captions'               => true,
			'download'               => false,
			'class'                  => '',
		);
	}

	/**
	 * HTML allowed in the grid markup, for escaping it with wp_kses() at output.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$allowed = wp_kses_allowed_html( 'post' );

		$allowed['button'] = array_merge(
			isset( $allowed['button'] ) ? $allowed['button'] : array(),
			array(
				'type'         => true,
				'class'        => true,
				'hidden'       => true,
				'aria-label'   => true,
				'aria-pressed' => true,
				'data-filter'  => true,
				'data-items'   => true,
				'data-album'   => true,
				'data-title'   => true,
				'data-slug'    => true,
			)
		);
		$allowed['img']    = array_merge(
			isset( $allowed['img'] ) ? $allowed['img'] : array(),
			array(
				'srcset'        => true,
				'sizes'         => true,
				'decoding'      => true,
				'fetchpriority' => true,
			)
		);
		$allowed['p']      = array_merge(
			isset( $allowed['p'] ) ? $allowed['p'] : array(),
			array(
				'class'     => true,
				'role'      => true,
				'aria-live' => true,
			)
		);
		$allowed['div']    = array_merge(
			isset( $allowed['div'] ) ? $allowed['div'] : array(),
			array( 'data-coverfold' => true )
		);

		/**
		 * Filters the HTML allowed in the album grid output.
		 *
		 * @param array $allowed Allowed tags and attributes, as for wp_kses().
		 */
		return apply_filters( 'coverfold_allowed_html', $allowed );
	}

	/**
	 * Interpret yes/no style values.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function to_bool( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		return in_array( strtolower( trim( (string) $value ) ), array( '1', 'yes', 'true', 'on' ), true );
	}

	/**
	 * Normalize and validate arguments.
	 *
	 * @param array $args Raw arguments.
	 * @return array
	 */
	public static function normalize( array $args ) {
		$args = wp_parse_args( $args, self::defaults() );

		foreach ( array( 'show_title', 'show_count', 'filters', 'filter_all', 'videos', 'thumbnails', 'hide_thumbs_fullscreen', 'zoom', 'fullscreen', 'slideshow', 'slideshow_autostart', 'captions', 'download' ) as $key ) {
			$args[ $key ] = self::to_bool( $args[ $key ] );
		}

		foreach ( array( 'categories', 'include' ) as $key ) {
			if ( is_string( $args[ $key ] ) ) {
				$args[ $key ] = '' === trim( $args[ $key ] ) ? array() : array_map( 'trim', explode( ',', $args[ $key ] ) );
			}
			$args[ $key ] = array_values(
				array_filter(
					(array) $args[ $key ],
					static function ( $value ) {
						return '' !== (string) $value;
					}
				)
			);
		}
		$args['include'] = array_values( array_filter( array_map( 'absint', $args['include'] ) ) );

		$args['number']         = (int) $args['number'] > 0 ? (int) $args['number'] : -1;
		$args['per_page']       = max( 0, min( 100, (int) $args['per_page'] ) );
		$args['columns']        = max( 1, min( 6, (int) $args['columns'] ) );
		$args['columns_tablet'] = max( 1, min( 6, (int) $args['columns_tablet'] ) );
		$args['columns_mobile'] = max( 1, min( 6, (int) $args['columns_mobile'] ) );
		$args['gap']            = max( 0, min( 100, (int) $args['gap'] ) );

		$args['orderby'] = in_array( $args['orderby'], array( 'date', 'title', 'menu_order', 'rand', 'modified' ), true ) ? $args['orderby'] : 'date';
		$args['order']   = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';

		$args['title_tag']    = in_array( $args['title_tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ? $args['title_tag'] : 'h3';
		$args['title_align']  = in_array( $args['title_align'], array( 'left', 'center', 'right' ), true ) ? $args['title_align'] : 'center';
		$args['filter_align'] = in_array( $args['filter_align'], array( 'left', 'center', 'right' ), true ) ? $args['filter_align'] : 'center';
		$args['filter_order'] = 'albums' === $args['filter_order'] ? 'albums' : 'name';
		$args['hover']        = in_array( $args['hover'], array( 'zoom', 'none' ), true ) ? $args['hover'] : 'zoom';
		$args['image_size']   = sanitize_key( $args['image_size'] ) ? (string) $args['image_size'] : Coverfold_Post_Type::IMAGE_SIZE;
		$args['all_label']    = '' !== trim( (string) $args['all_label'] ) ? (string) $args['all_label'] : __( 'All', 'coverfold' );

		return $args;
	}

	/**
	 * Query the albums to show.
	 *
	 * @param array $args Normalized arguments.
	 * @return WP_Post[]
	 */
	public static function query( array $args ) {
		$query_args = array(
			'post_type'        => Coverfold_Post_Type::POST_TYPE,
			'post_status'      => 'publish',
			'posts_per_page'   => $args['number'],
			'orderby'          => $args['orderby'],
			'order'            => $args['order'],
			'no_found_rows'    => true,
			'suppress_filters' => false,
		);

		if ( $args['include'] ) {
			$query_args['post__in'] = $args['include'];
			if ( 'date' === $args['orderby'] && empty( $args['categories'] ) ) {
				$query_args['orderby'] = 'post__in';
			}
		}

		if ( $args['categories'] ) {
			$numeric                 = array_filter( $args['categories'], 'is_numeric' );
			$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => Coverfold_Post_Type::TAXONOMY,
					'field'    => count( $numeric ) === count( $args['categories'] ) ? 'term_id' : 'slug',
					'terms'    => count( $numeric ) === count( $args['categories'] ) ? array_map( 'absint', $args['categories'] ) : array_map( 'sanitize_title', $args['categories'] ),
				),
			);
		}

		/**
		 * Filters the album query arguments.
		 *
		 * @param array $query_args WP_Query arguments.
		 * @param array $args       Render arguments.
		 */
		$query = new WP_Query( apply_filters( 'coverfold_query_args', $query_args, $args ) );
		return $query->posts;
	}

	/**
	 * Render the grid.
	 *
	 * @param array $args Render arguments (see defaults()).
	 * @return string HTML.
	 */
	public static function render( array $args = array() ) {
		$args   = self::normalize( $args );
		$albums = self::query( $args );

		if ( ! $albums ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<p class="coverfold-empty">' . esc_html__( 'No albums found. Add albums under CoverFold in the dashboard.', 'coverfold' ) . '</p>';
			}
			return '';
		}

		Coverfold_Assets::enqueue();
		++self::$instance;

		$cards     = array();
		$terms_map = array();
		foreach ( $albums as $album ) {
			$terms = get_the_terms( $album, Coverfold_Post_Type::TAXONOMY );
			$terms = ( $terms && ! is_wp_error( $terms ) ) ? $terms : array();
			foreach ( $terms as $term ) {
				$terms_map[ $term->term_id ] = $term;
			}
			$cards[] = self::render_card( $album, $terms, $args );
		}

		// Foldbox lightbox options.
		$config = array(
			'captions'               => $args['captions'],
			'thumbnails'             => $args['thumbnails'],
			'hideThumbsInFullscreen' => $args['thumbnails'] && $args['hide_thumbs_fullscreen'],
			'zoom'                   => $args['zoom'],
			'fullscreen'             => $args['fullscreen'],
			'slideshow'              => $args['slideshow'],
			'slideshowAutostart'     => $args['slideshow'] && $args['slideshow_autostart'],
			'download'               => $args['download'],
			/**
			 * Filters whether the address bar follows the open album, photo and
			 * category (#album=slug&photo=2, #category=slug), so visitors can share it.
			 *
			 * @param bool $enabled Default true.
			 */
			'deepLinks'              => (bool) apply_filters( 'coverfold_deep_links', true ),
		);

		// Load more: coverfold.js hides albums past the first batch. Every album
		// is in the HTML, so all of them show when JavaScript is off.
		$paged = $args['per_page'] > 0 && count( $albums ) > $args['per_page'];
		if ( $paged ) {
			$config['perPage'] = $args['per_page'];
		}

		$classes = array(
			'coverfold',
			'coverfold--hover-' . $args['hover'],
			$args['filters'] ? 'coverfold--filterable' : '',
			implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $args['class'] ) ) ),
		);

		$style = sprintf(
			'--coverfold-columns:%d;--coverfold-columns-tablet:%d;--coverfold-columns-mobile:%d;--coverfold-gap:%dpx;',
			$args['columns'],
			$args['columns_tablet'],
			$args['columns_mobile'],
			$args['gap']
		);

		$html  = sprintf(
			'<div id="coverfold-%1$d" class="%2$s" style="%3$s" data-coverfold="%4$s">',
			self::$instance,
			esc_attr( implode( ' ', array_filter( $classes ) ) ),
			esc_attr( $style ),
			esc_attr( wp_json_encode( $config ) )
		);
		$html .= $args['filters'] ? self::render_filters( $terms_map, $args ) : '';
		// Announces how many albums a filter or Load more shows (filled in by coverfold.js).
		$html .= $args['filters'] || $paged ? '<p class="coverfold-status" role="status" aria-live="polite"></p>' : '';
		$html .= '<div class="coverfold-grid">' . implode( '', $cards ) . '</div>';
		if ( $paged ) {
			// Hidden until coverfold.js takes over, so it never shows without JavaScript.
			$html .= sprintf(
				'<div class="coverfold-more-wrap"><button type="button" class="coverfold-more" hidden>%s</button></div>',
				esc_html__( 'Load more', 'coverfold' )
			);
		}
		$html .= '</div>';

		/**
		 * Filters the grid HTML.
		 *
		 * @param string    $html   Markup.
		 * @param array     $args   Render arguments.
		 * @param WP_Post[] $albums Albums shown.
		 */
		return apply_filters( 'coverfold_grid_html', $html, $args, $albums );
	}

	/**
	 * Category filter buttons, limited to categories that have albums in this grid.
	 *
	 * @param WP_Term[] $terms Terms keyed by ID.
	 * @param array     $args  Normalized arguments.
	 * @return string
	 */
	private static function render_filters( array $terms, array $args ) {
		if ( ! $terms ) {
			return '';
		}
		// Alphabetical, or in the order each category first appears in the grid.
		if ( 'albums' !== $args['filter_order'] ) {
			uasort(
				$terms,
				static function ( $a, $b ) {
					return strcasecmp( $a->name, $b->name );
				}
			);
		}

		$buttons = array();
		if ( $args['filter_all'] ) {
			$buttons[] = sprintf(
				'<button type="button" class="coverfold-filter is-active" data-filter="*" aria-pressed="true">%s</button>',
				esc_html( $args['all_label'] )
			);
		}
		$first = ! $args['filter_all'];
		foreach ( $terms as $term ) {
			$buttons[] = sprintf(
				'<button type="button" class="coverfold-filter%1$s" data-filter=".coverfold-cat-%2$s" data-slug="%5$s" aria-pressed="%3$s">%4$s</button>',
				$first ? ' is-active' : '',
				esc_attr( (string) $term->term_id ),
				$first ? 'true' : 'false',
				esc_html( $term->name ),
				esc_attr( $term->slug )
			);
			$first     = false;
		}

		return sprintf(
			'<div class="coverfold-filters coverfold-filters--%1$s" role="group" aria-label="%2$s">%3$s</div>',
			esc_attr( $args['filter_align'] ),
			esc_attr__( 'Filter albums', 'coverfold' ),
			implode( '', $buttons )
		);
	}

	/**
	 * JSON for a data attribute.
	 *
	 * Plain esc_attr() leaves existing entities such as &quot; as they are, so the
	 * browser would decode them inside a JSON string and break the JSON. Writing
	 * &, quotes and angle brackets as \\uXXXX sequences leaves nothing to decode.
	 *
	 * @param array $data Data to encode.
	 * @return string JSON, still to be escaped with esc_attr().
	 */
	public static function json_for_attribute( array $data ) {
		return (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	}

	/**
	 * One album card.
	 *
	 * @param WP_Post   $album Album.
	 * @param WP_Term[] $terms Album categories.
	 * @param array     $args  Normalized arguments.
	 * @return string
	 */
	private static function render_card( WP_Post $album, array $terms, array $args ) {
		$items = Coverfold_Album::get_items(
			$album->ID,
			array(
				'videos'   => $args['videos'],
				'captions' => $args['captions'],
			)
		);
		$title = get_the_title( $album );

		$classes = array( 'coverfold-item' );
		foreach ( $terms as $term ) {
			$classes[] = 'coverfold-cat-' . $term->term_id;
		}

		$cover = self::cover_html( $album, $args['image_size'] );

		$label = wp_strip_all_tags( $title );
		/* translators: %s: album title. */
		$name = sprintf( __( 'Open album: %s', 'coverfold' ), $label );
		if ( $args['show_count'] && $items ) {
			$count  = self::count_label( $items );
			$cover .= '<span class="coverfold-count">' . esc_html( $count ) . '</span>';
			// The visible count is part of the button's name (WCAG 2.5.3).
			/* translators: 1: album title, 2: photo and video count such as "4 photos · 1 video". */
			$name = sprintf( __( 'Open album: %1$s, %2$s', 'coverfold' ), $label, $count );
		}

		if ( $items ) {
			$card = sprintf(
				'<button type="button" class="coverfold-card" data-items="%1$s" data-album="%4$s" data-title="%5$s" aria-label="%2$s">%3$s</button>',
				esc_attr( self::json_for_attribute( $items ) ),
				esc_attr( $name ),
				$cover,
				esc_attr( $album->post_name ),
				esc_attr( $label )
			);
		} else {
			$card = '<div class="coverfold-card is-empty">' . $cover . '</div>';
		}

		$heading = '';
		if ( $args['show_title'] && '' !== $title ) {
			$heading = sprintf(
				'<%1$s class="coverfold-title coverfold-title--%2$s">%3$s</%1$s>',
				tag_escape( $args['title_tag'] ),
				esc_attr( $args['title_align'] ),
				esc_html( wp_strip_all_tags( $title ) )
			);
		}

		return sprintf(
			'<div class="%1$s"><div class="coverfold-item__inner">%2$s%3$s</div></div>',
			esc_attr( implode( ' ', $classes ) ),
			$card,
			$heading
		);
	}

	/**
	 * Cover image: featured image, else the first image in the album.
	 *
	 * @param WP_Post $album Album.
	 * @param string  $size  Image size.
	 * @return string
	 */
	private static function cover_html( WP_Post $album, $size ) {
		$cover_id = (int) get_post_thumbnail_id( $album );
		if ( ! $cover_id ) {
			foreach ( Coverfold_Album::get_media_ids( $album->ID ) as $id ) {
				if ( wp_attachment_is_image( $id ) ) {
					$cover_id = $id;
					break;
				}
			}
		}

		if ( $cover_id ) {
			$img = wp_get_attachment_image(
				$cover_id,
				$size,
				false,
				array(
					'class'   => 'coverfold-cover__img',
					'loading' => 'lazy',
					'alt'     => wp_strip_all_tags( get_the_title( $album ) ),
				)
			);
			return '<span class="coverfold-cover">' . $img . '</span>';
		}

		return '<span class="coverfold-cover coverfold-cover--placeholder" aria-hidden="true"></span>';
	}

	/**
	 * "12 photos · 2 videos" label.
	 *
	 * @param array[] $items Lightbox items.
	 * @return string
	 */
	private static function count_label( array $items ) {
		$photos = 0;
		$videos = 0;
		foreach ( $items as $item ) {
			if ( isset( $item['alt'] ) ) {
				++$photos;
			} else {
				++$videos;
			}
		}
		$parts = array();
		if ( $photos ) {
			/* translators: %d: number of photos. */
			$parts[] = sprintf( _n( '%d photo', '%d photos', $photos, 'coverfold' ), $photos );
		}
		if ( $videos ) {
			/* translators: %d: number of videos. */
			$parts[] = sprintf( _n( '%d video', '%d videos', $videos, 'coverfold' ), $videos );
		}
		return implode( ' · ', $parts );
	}
}
