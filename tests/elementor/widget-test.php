<?php
/**
 * Elementor widget test, run by tests/elementor/run.sh inside WordPress
 * Playground with the latest Elementor. Renders the CoverFold widget (and
 * Album Station's old widget name) through Elementor with each control changed,
 * checks the HTML, then generates Elementor's CSS for the style controls.
 * Creates its own sample albums (no network). Writes /out/results.txt.
 *
 * A test script, not plugin code: not in the zip, skipped by PHPCS.
 */
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
wp_set_current_user( 1 );
add_filter( 'pre_http_request', static fn() => new WP_Error( 'test', 'No network in tests.' ) );

// Sample content: three categories, six albums with small generated images.
function cf_image( $name, $rgb ) {
	$im = imagecreatetruecolor( 600, 400 );
	imagefill( $im, 0, 0, imagecolorallocate( $im, $rgb[0], $rgb[1], $rgb[2] ) );
	$upload = wp_upload_dir();
	$file   = $upload['path'] . '/' . sanitize_title( $name ) . '.jpg';
	imagejpeg( $im, $file, 80 );
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => $name, 'post_status' => 'inherit' ), $file );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return $id;
}
$cf_albums = array(
	array( 'Beach Wedding', 'Weddings', array( 38, 120, 200 ), 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ),
	array( 'Garden Ceremony', 'Weddings', array( 70, 150, 90 ), '' ),
	array( 'Music Festival', 'Events', array( 200, 60, 90 ), '' ),
	array( 'Charity Run', 'Events', array( 230, 140, 40 ), '' ),
	array( 'Studio Portraits', 'Portraits', array( 110, 80, 170 ), '' ),
	array( 'City Lights', 'Portraits', array( 30, 40, 70 ), '' ),
);
foreach ( $cf_albums as $cf_album ) {
	list( $cf_title, $cf_cat, $cf_rgb, $cf_video ) = $cf_album;
	$cf_term = term_exists( $cf_cat, 'coverfold_category' ) ?: wp_insert_term( $cf_cat, 'coverfold_category' );
	$cf_id   = wp_insert_post( array( 'post_type' => 'coverfold_album', 'post_status' => 'publish', 'post_title' => $cf_title ) );
	$cf_media = array();
	for ( $i = 1; $i <= 4; $i++ ) {
		$cf_media[] = cf_image( $cf_title . ' ' . $i, array( ( $cf_rgb[0] + $i * 20 ) % 255, $cf_rgb[1], $cf_rgb[2] ) );
	}
	set_post_thumbnail( $cf_id, $cf_media[0] );
	update_post_meta( $cf_id, '_coverfold_media', implode( ',', $cf_media ) );
	update_post_meta( $cf_id, '_coverfold_video_links', $cf_video );
	wp_set_object_terms( $cf_id, (int) $cf_term['term_id'], 'coverfold_category' );
}

$lines  = array();
$errors = array();
set_error_handler(
	static function ( $no, $msg, $file, $line ) use ( &$errors ) {
		if ( false !== strpos( $file, '/plugins/coverfold/' ) ) {
			$errors[] = "$no $msg @ $file:$line";
		}
		return false;
	}
);

$el = \Elementor\Plugin::$instance;
$el->widgets_manager->get_widget_types();
$lines[] = 'elementor=' . ELEMENTOR_VERSION
	. ' widget=' . ( $el->widgets_manager->get_widget_types( 'coverfold-album-grid' ) ? 'yes' : 'no' )
	. ' legacy=' . ( $el->widgets_manager->get_widget_types( 'as-gallery' ) ? 'yes' : 'no' )
	. ' legacy_in_panel=' . ( $el->widgets_manager->get_widget_types( 'as-gallery' ) && $el->widgets_manager->get_widget_types( 'as-gallery' )->show_in_panel() ? 'yes' : 'no' );

function cf_render( $type, $settings ) {
	$data = array(
		'id'         => substr( md5( wp_json_encode( $settings ) . $type ), 0, 7 ),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
	$element = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $data );
	if ( ! $element ) {
		return '';
	}
	ob_start();
	$element->print_element();
	return (string) ob_get_clean();
}
function cf_config( $html ) {
	return preg_match( '/data-coverfold="([^"]*)"/', $html, $m ) ? json_decode( html_entity_decode( $m[1], ENT_QUOTES ), true ) : array();
}
function cf_titles( $html ) {
	preg_match_all( '/class="coverfold-title[^"]*">([^<]*)</', $html, $m );
	return $m[1];
}
function cf_cards( $html ) {
	return preg_match_all( '/class="[^"]*\bcoverfold-item\b/', $html );
}
function cf_items_of( $html, $title ) {
	// data-items of the card whose title is $title.
	if ( ! preg_match_all( '/data-items="([^"]*)"[^>]*>.*?coverfold-title[^>]*>([^<]*)</s', $html, $m, PREG_SET_ORDER ) ) {
		return array();
	}
	foreach ( $m as $set ) {
		if ( $set[2] === $title ) {
			return json_decode( html_entity_decode( $set[1], ENT_QUOTES ), true );
		}
	}
	return array();
}

$weddings = get_term_by( 'name', 'Weddings', 'coverfold_category' );
$events   = get_term_by( 'name', 'Events', 'coverfold_category' );
$w        = 'coverfold-album-grid';

$cases = array(
	// label => array( settings, check returning true or a message ).
	'defaults'                => array( array(), static function ( $h ) {
		$c = cf_config( $h );
		return false !== strpos( $h, '--coverfold-columns:4;--coverfold-columns-tablet:2;--coverfold-columns-mobile:1;--coverfold-gap:20px' )
			&& false !== strpos( $h, 'coverfold--hover-zoom' ) && 6 === cf_cards( $h )
			&& false !== strpos( $h, '<h3 class="coverfold-title coverfold-title--center' ) && false === strpos( $h, 'coverfold-count' )
			&& false !== strpos( $h, 'coverfold-filters--center' ) && false !== strpos( $h, 'data-filter="*"' )
			&& $c['captions'] && $c['thumbnails'] && $c['hideThumbsInFullscreen'] && $c['zoom'] && $c['fullscreen'] && $c['slideshow'] && ! $c['slideshowAutostart'] && ! $c['download']
			?: 'defaults wrong: ' . wp_json_encode( $c );
	} ),
	'categories=Weddings'     => array( array( 'categories' => array( (string) $weddings->term_id ) ), static fn( $h ) => 2 === cf_cards( $h ) ?: 'cards=' . cf_cards( $h ) ),
	'categories=2 terms'      => array( array( 'categories' => array( (string) $weddings->term_id, (string) $events->term_id ) ), static fn( $h ) => 4 === cf_cards( $h ) ?: 'cards=' . cf_cards( $h ) ),
	'number=3'                => array( array( 'number' => 3 ), static fn( $h ) => 3 === cf_cards( $h ) ?: 'cards=' . cf_cards( $h ) ),
	'per_page=4'              => array( array( 'per_page' => 4 ), static fn( $h ) => 6 === cf_cards( $h ) && 4 === ( cf_config( $h )['perPage'] ?? 0 ) && preg_match( '/<button(?=[^>]*class="coverfold-more")(?=[^>]*\shidden[\s>=])[^>]*>Load more<\/button>/', $h ) && false !== strpos( $h, 'class="coverfold-status"' ) ?: 'load more missing: ' . wp_json_encode( cf_config( $h ) ) ),
	'per_page=6 (all fit)'    => array( array( 'per_page' => 6 ), static fn( $h ) => 6 === cf_cards( $h ) && ! isset( cf_config( $h )['perPage'] ) && false === strpos( $h, 'coverfold-more' ) ?: 'load more shown when all albums fit' ),
	'per_page=0'              => array( array( 'per_page' => 0 ), static fn( $h ) => false === strpos( $h, 'coverfold-more' ) && ! isset( cf_config( $h )['perPage'] ) ?: 'load more shown when off' ),
	'orderby=title ASC'       => array( array( 'orderby' => 'title', 'order' => 'ASC' ), static fn( $h ) => 'Beach Wedding' === ( cf_titles( $h )[0] ?? '' ) ?: implode( ',', cf_titles( $h ) ) ),
	'orderby=title DESC'      => array( array( 'orderby' => 'title', 'order' => 'DESC' ), static fn( $h ) => 'Studio Portraits' === ( cf_titles( $h )[0] ?? '' ) ?: implode( ',', cf_titles( $h ) ) ),
	'orderby=menu_order'      => array( array( 'orderby' => 'menu_order', 'order' => 'ASC' ), static fn( $h ) => 6 === cf_cards( $h ) ?: 'cards=' . cf_cards( $h ) ),
	'orderby=rand'            => array( array( 'orderby' => 'rand' ), static fn( $h ) => 6 === cf_cards( $h ) ?: 'cards=' . cf_cards( $h ) ),
	'columns 3/1/2'           => array( array( 'grid_layout' => '3', 'grid_layout_tablet' => '1', 'grid_layout_mobile' => '2' ), static fn( $h ) => false !== strpos( $h, '--coverfold-columns:3;--coverfold-columns-tablet:1;--coverfold-columns-mobile:2;' ) ?: 'columns not applied' ),
	'columns 6'               => array( array( 'grid_layout' => '6' ), static fn( $h ) => false !== strpos( $h, '--coverfold-columns:6;' ) ?: 'columns not applied' ),
	'gap=35'                  => array( array( 'gap' => array( 'unit' => 'px', 'size' => 35 ) ), static fn( $h ) => false !== strpos( $h, '--coverfold-gap:35px' ) ?: 'gap not applied' ),
	'gap=0'                   => array( array( 'gap' => array( 'unit' => 'px', 'size' => 0 ) ), static fn( $h ) => false !== strpos( $h, '--coverfold-gap:0px' ) ?: 'gap 0 not applied' ),
	'hover=none'              => array( array( 'hover' => 'none' ), static fn( $h ) => false !== strpos( $h, 'coverfold--hover-none' ) ?: 'hover not applied' ),
	'show_title=no'           => array( array( 'show_title' => '' ), static fn( $h ) => false === strpos( $h, 'coverfold-title' ) ?: 'titles still shown' ),
	'heading_type=h5'         => array( array( 'heading_type' => 'h5' ), static fn( $h ) => false !== strpos( $h, '<h5 class="coverfold-title' ) ?: 'tag not applied' ),
	'heading_type=p'          => array( array( 'heading_type' => 'p' ), static fn( $h ) => false !== strpos( $h, '<p class="coverfold-title' ) ?: 'tag not applied' ),
	'alignment_text=right'    => array( array( 'alignment_text' => 'right' ), static fn( $h ) => false !== strpos( $h, 'coverfold-title--right' ) ?: 'align not applied' ),
	'show_count=yes'          => array( array( 'show_count' => 'yes' ), static fn( $h ) => 6 === substr_count( $h, 'coverfold-count' ) ?: 'count badges=' . substr_count( $h, 'coverfold-count' ) ),
	'show_filters=no'         => array( array( 'show_filters' => '' ), static fn( $h ) => false === strpos( $h, 'coverfold-filters' ) && false === strpos( $h, 'coverfold--filterable' ) ?: 'filters still shown' ),
	'show_filter_all=no'      => array( array( 'show_filter_all' => '' ), static fn( $h ) => false === strpos( $h, 'data-filter="*"' ) && preg_match( '/class="coverfold-filter is-active" data-filter="\.coverfold-cat-/', $h ) ?: 'All still shown or no active category' ),
	'all_label=Everything'    => array( array( 'all_label' => 'Everything <b>' ), static fn( $h ) => false !== strpos( $h, '>Everything &lt;b&gt;</button>' ) ?: 'label not applied or not escaped' ),
	'filter align=left'       => array( array( 'isotop_alignment_text' => 'left' ), static fn( $h ) => false !== strpos( $h, 'coverfold-filters--left' ) ?: 'filter align not applied' ),
	'is_video=no'             => array( array( 'is_video' => '' ), static function ( $h ) {
		$items = cf_items_of( $h, 'Beach Wedding' );
		$types = array_count_values( array_map( static fn( $i ) => $i['type'] ?? 'image', $items ) );
		return ! isset( $types['youtube'] ) && ! isset( $types['video'] ) && ! empty( $items ) ?: 'videos still in album: ' . wp_json_encode( $types );
	} ),
	'is_video=yes'            => array( array( 'is_video' => 'yes' ), static function ( $h ) {
		$items = cf_items_of( $h, 'Beach Wedding' );
		return count( $items ) > 4 ?: 'video missing: ' . count( $items ) . ' items';
	} ),
	'captions=no'             => array( array( 'captions' => '' ), static fn( $h ) => false === cf_config( $h )['captions'] ?: 'captions still on' ),
	'is_thumbnail=no'         => array( array( 'is_thumbnail' => '' ), static fn( $h ) => false === cf_config( $h )['thumbnails'] && false === cf_config( $h )['hideThumbsInFullscreen'] ?: wp_json_encode( cf_config( $h ) ) ),
	'hide_thumbs_fs=no'       => array( array( 'hide_thumbnail_on_fullscreen' => '' ), static fn( $h ) => false === cf_config( $h )['hideThumbsInFullscreen'] ?: 'still hiding' ),
	'is_zoom=no'              => array( array( 'is_zoom' => '' ), static fn( $h ) => false === cf_config( $h )['zoom'] ?: 'zoom still on' ),
	'is_full_screen=no'       => array( array( 'is_full_screen' => '' ), static fn( $h ) => false === cf_config( $h )['fullscreen'] ?: 'fullscreen still on' ),
	'is_autoplay=no'          => array( array( 'is_autoplay' => '', 'slideshow_autostart' => 'yes' ), static fn( $h ) => false === cf_config( $h )['slideshow'] && false === cf_config( $h )['slideshowAutostart'] ?: wp_json_encode( cf_config( $h ) ) ),
	'slideshow_autostart=yes' => array( array( 'slideshow_autostart' => 'yes' ), static fn( $h ) => true === cf_config( $h )['slideshowAutostart'] ?: 'autostart off' ),
	'download=yes'            => array( array( 'download' => 'yes' ), static fn( $h ) => true === cf_config( $h )['download'] ?: 'download off' ),
	'filter_order default'    => array( array( 'orderby' => 'title', 'order' => 'DESC' ), static fn( $h ) => preg_match( '/data-slug="events".*data-slug="portraits".*data-slug="weddings"/s', $h ) ? true : 'filters not alphabetical' ),
	'filter_order=albums'     => array( array( 'orderby' => 'title', 'order' => 'DESC', 'filter_order' => 'albums' ), static fn( $h ) => preg_match( '/data-slug="portraits".*data-slug="events".*data-slug="weddings"/s', $h ) ? true : 'filters not in album order' ),
	'share link attributes'   => array( array(), static fn( $h ) => 6 === preg_match_all( '/data-album="[a-z0-9-]+"/', $h ) && true === ( cf_config( $h )['deepLinks'] ?? null ) ?: 'data-album or deepLinks missing' ),
);

$pass = 0;
foreach ( $cases as $label => $case ) {
	list( $settings, $check ) = $case;
	$html   = cf_render( $w, $settings );
	if ( 'defaults' === $label ) {
		file_put_contents( '/out/defaults.html', $html );
	}
	$result = '' === $html ? 'no output' : $check( $html );
	if ( true === $result ) {
		$pass++;
	} else {
		$lines[] = "FAIL $label: $result";
	}
}
$lines[] = "controls: $pass/" . count( $cases ) . ' pass';

// Album Station's old widget with settings an Album Station page would have.
$legacy = cf_render(
	'as-gallery',
	array(
		'grid_layout'                  => '3',
		'is_video'                     => 'yes',
		'is_full_screen'               => 'yes',
		'is_thumbnail'                 => 'yes',
		'hide_thumbnail_on_fullscreen' => '',
		'is_zoom'                      => '',
		'is_autoplay'                  => 'yes',
		'heading_type'                 => 'h2',
		'alignment_text'               => 'left',
		'show_filters'                 => 'yes',
		'isotop_alignment_text'        => 'right',
		'text_color'                   => '#123456',
	)
);
$c       = cf_config( $legacy );
$lines[] = 'legacy: cards=' . cf_cards( $legacy )
	. ' columns3=' . ( false !== strpos( $legacy, '--coverfold-columns:3;' ) ? 'yes' : 'no' )
	. ' h2_left=' . ( false !== strpos( $legacy, '<h2 class="coverfold-title coverfold-title--left' ) ? 'yes' : 'no' )
	. ' filters_right=' . ( false !== strpos( $legacy, 'coverfold-filters--right' ) ? 'yes' : 'no' )
	. ' zoom=' . wp_json_encode( $c['zoom'] ?? null ) . ' hideThumbsFs=' . wp_json_encode( $c['hideThumbsInFullscreen'] ?? null )
	. ' widget_class=' . ( false !== strpos( $legacy, 'elementor-widget-as-gallery' ) ? 'yes' : 'no' );
// The old widget with no saved settings at all (an untouched Album Station widget).
$bare    = cf_render( 'as-gallery', array() );
$lines[] = 'legacy_bare: cards=' . cf_cards( $bare ) . ' columns4=' . ( false !== strpos( $bare, '--coverfold-columns:4;' ) ? 'yes' : 'no' ) . ' filters=' . ( false !== strpos( $bare, 'coverfold-filters' ) ? 'yes' : 'no' );

// Style tab: Elementor's generated CSS for a page using every style control.
$style = array(
	'ratio'                                => '1 / 1',
	'border_border'                        => 'solid',
	'border_width'                         => array( 'unit' => 'px', 'top' => '3', 'right' => '3', 'bottom' => '3', 'left' => '3', 'isLinked' => true ),
	'border_color'                         => '#ff0000',
	'card_radius'                          => array( 'unit' => 'px', 'size' => 12 ),
	'title_padding'                        => array( 'unit' => 'px', 'top' => '7', 'right' => '7', 'bottom' => '7', 'left' => '7', 'isLinked' => true ),
	'text_color'                           => '#00aa00',
	'content_typography_typography'        => 'custom',
	'content_typography_font_size'         => array( 'unit' => 'px', 'size' => 27 ),
	'title_spacing'                        => array( 'unit' => 'px', 'size' => 9 ),
	'filter_typography_typography'         => 'custom',
	'filter_typography_font_size'          => array( 'unit' => 'px', 'size' => 13 ),
	'isotope_title_padding'                => array( 'unit' => 'px', 'top' => '4', 'right' => '11', 'bottom' => '4', 'left' => '11', 'isLinked' => false ),
	'isotope_title_margin'                 => array( 'unit' => 'px', 'top' => '0', 'right' => '6', 'bottom' => '0', 'left' => '6', 'isLinked' => false ),
	'filter_border_border'                 => 'dashed',
	'filter_border_width'                  => array( 'unit' => 'px', 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'isLinked' => true ),
	'filter_border_color'                  => '#0000ff',
	'isotope_filter_border_radius'         => array( 'unit' => 'px', 'top' => '5', 'right' => '5', 'bottom' => '5', 'left' => '5', 'isLinked' => true ),
	'isotope_filter_spacing'               => array( 'unit' => 'px', 'size' => 41 ),
	'isotope_text_color'                   => '#111111',
	'isotope_background_color'             => '#eeeeee',
	'isotope_hover_text_color'             => '#222222',
	'isotope_hover_background_color'       => '#dddddd',
	'isotope_active_text_color'            => '#333333',
	'isotope_active_background_color'      => '#cccccc',
	'show_count'                           => 'yes',
);
$pid  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'elementor-styled', 'post_title' => 'Elementor styled' ) );
$data = array( array( 'id' => 'c0ffee1', 'elType' => 'container', 'settings' => array(), 'isInner' => false, 'elements' => array(
	array( 'id' => 'f00d001', 'elType' => 'widget', 'widgetType' => $w, 'settings' => $style, 'elements' => array() ),
) ) );
update_post_meta( $pid, '_elementor_edit_mode', 'builder' );
update_post_meta( $pid, '_elementor_template_type', 'wp-page' );
update_post_meta( $pid, '_elementor_version', ELEMENTOR_VERSION );
update_post_meta( $pid, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
$css_file = \Elementor\Core\Files\CSS\Post::create( $pid );
$css_file->update();
$css = (string) $css_file->get_content();
file_put_contents( '/out/styled.css', $css );
$want = array(
	'ratio'            => '--coverfold-ratio:1 / 1',
	'card border'      => '.coverfold-card{border-style:solid',
	'card border w'    => 'border-width:3px 3px 3px 3px',
	'card radius'      => '--coverfold-radius:12px',
	'card padding'     => 'padding:7px 7px 7px 7px',
	'title color'      => '.coverfold-title{color:#00aa00',
	'title font'       => 'font-size:27px',
	'title spacing'    => 'margin-top:9px',
	'filter font'      => 'font-size:13px',
	'filter padding'   => 'padding:4px 11px 4px 11px',
	'filter margin'    => 'margin:0px 6px 0px 6px',
	'filter border'    => 'border-style:dashed',
	'filter radius'    => 'border-radius:5px 5px 5px 5px',
	'filter spacing'   => '.coverfold-filters{margin-bottom:41px',
	'filter normal'    => 'background-color:#eeeeee',
	'filter hover'     => '.coverfold-filter:hover{color:#222222',
	'filter hover bg'  => 'background-color:#dddddd',
	'filter active'    => '.coverfold-filter.is-active{color:#333333',
	'filter active bg' => 'background-color:#cccccc',
);
$missing = array();
foreach ( $want as $label => $needle ) {
	if ( false === strpos( str_replace( array( "\n", ': ' ), array( '', ':' ), $css ), $needle ) ) {
		$missing[] = $label;
	}
}
$lines[] = 'style css: ' . ( count( $want ) - count( $missing ) ) . '/' . count( $want ) . ' found' . ( $missing ? ' missing=' . implode( ',', $missing ) : '' ) . ' bytes=' . strlen( $css );
$lines[] = 'styled_page=' . get_permalink( $pid );
$lines[] = 'plugin_notices=' . count( $errors );
$lines   = array_merge( $lines, $errors );
file_put_contents( '/out/results.txt', implode( "\n", $lines ) . "\n" );
