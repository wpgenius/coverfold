<?php
/**
 * Without Elementor, only the small loader is included and the widget classes
 * stay unloaded. Run by tests/elementor/run.sh; not plugin code.
 */
require_once '/wordpress/wp-load.php';
$files = array_filter( get_included_files(), static fn( $f ) => false !== strpos( $f, '/coverfold/includes/elementor/' ) );
file_put_contents(
	'/out/without-elementor.txt',
	'elementor_loaded=' . ( did_action( 'elementor/loaded' ) ? 'yes' : 'no' )
	. ' widget_class=' . ( class_exists( 'Coverfold_Elementor_Widget', false ) ? 'yes' : 'no' )
	. ' files=' . implode( ',', array_map( 'basename', $files ) ) . "\n"
);
