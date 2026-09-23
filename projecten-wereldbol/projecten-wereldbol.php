<?php
/**
 * Plugin Name:       Projecten Wereldbol
 * Description:       Een draaiende, versleepbare wereldbol met projectlocaties. Beschikbaar als Bricks-element en als shortcode [projecten_wereldbol].
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * Text Domain:       projecten-wereldbol
 */

defined( 'ABSPATH' ) || exit;

define( 'PWB_VERSION', '1.0.0' );
define( 'PWB_FILE', __FILE__ );
define( 'PWB_DIR', plugin_dir_path( __FILE__ ) );
define( 'PWB_URL', plugin_dir_url( __FILE__ ) );

require_once PWB_DIR . 'includes/post-type.php';
require_once PWB_DIR . 'includes/render.php';

/**
 * Scripts en styles registreren. Ze worden pas ingeladen als de wereldbol op de pagina staat.
 */
function pwb_register_assets() {
	wp_register_script( 'pwb-d3-array', PWB_URL . 'assets/vendor/d3-array.min.js', array(), '3.2.4', true );
	wp_register_script( 'pwb-d3-geo', PWB_URL . 'assets/vendor/d3-geo.min.js', array( 'pwb-d3-array' ), '3.1.1', true );
	wp_register_script( 'pwb-globe', PWB_URL . 'assets/js/wereldbol.js', array( 'pwb-d3-geo' ), PWB_VERSION, true );
	wp_register_style( 'pwb-globe', PWB_URL . 'assets/css/wereldbol.css', array(), PWB_VERSION );
}
add_action( 'wp_enqueue_scripts', 'pwb_register_assets', 5 );
add_action( 'admin_enqueue_scripts', 'pwb_register_assets', 5 );

function pwb_enqueue_assets() {
	if ( ! wp_script_is( 'pwb-globe', 'registered' ) ) {
		pwb_register_assets();
	}
	wp_enqueue_script( 'pwb-globe' );
	wp_enqueue_style( 'pwb-globe' );
}

/**
 * Bricks-element registreren (alleen als het Bricks-thema actief is).
 */
add_action(
	'init',
	function () {
		if ( class_exists( '\Bricks\Elements' ) ) {
			\Bricks\Elements::register_element( PWB_DIR . 'elements/globe.php' );
		}
	},
	11
);
