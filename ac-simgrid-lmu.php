<?php
/**
 * Plugin Name:       SimGrid LMU Integration
 * Plugin URI:        https://lilybank.agency
 * Description:       Surfaces live Le Mans Ultimate league data from The Sim Grid API on the Apex & Chill Racing League WordPress site.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            The Lilybank Agency Ltd.
 * Author URI:        https://lilybank.agency
 * License:           GPL-2.0-or-later
 * Text Domain:       ac-simgrid-lmu
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'AC_LMU_VERSION', '1.0.1' );
define( 'AC_LMU_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AC_LMU_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AC_LMU_TEXT_DOMAIN', 'ac-simgrid-lmu' );

// Autoload classes.
require_once AC_LMU_PLUGIN_DIR . 'includes/class-cache.php';
require_once AC_LMU_PLUGIN_DIR . 'includes/class-api.php';
require_once AC_LMU_PLUGIN_DIR . 'includes/class-shortcodes.php';
require_once AC_LMU_PLUGIN_DIR . 'includes/class-admin.php';

/**
 * Initialise the plugin on plugins_loaded.
 */
function ac_lmu_init() {
	// Initialise shortcodes (frontend).
	AC_LMU_Shortcodes::init();

	// Initialise admin only in the admin area.
	if ( is_admin() ) {
		AC_LMU_Admin::init();
	}
}
add_action( 'plugins_loaded', 'ac_lmu_init' );

/**
 * Enqueue frontend assets.
 */
function ac_lmu_enqueue_frontend_assets() {
	wp_enqueue_style(
		'ac-lmu-frontend',
		AC_LMU_PLUGIN_URL . 'assets/css/lmu-frontend.css',
		[],
		AC_LMU_VERSION
	);

	wp_enqueue_script(
		'ac-lmu-frontend',
		AC_LMU_PLUGIN_URL . 'assets/js/lmu-frontend.js',
		[],
		AC_LMU_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'ac_lmu_enqueue_frontend_assets' );

/**
 * Enqueue admin assets.
 */
function ac_lmu_enqueue_admin_assets( string $hook ) {
	if ( 'settings_page_ac-simgrid-lmu' !== $hook ) {
		return;
	}

	wp_enqueue_style(
		'ac-lmu-admin',
		AC_LMU_PLUGIN_URL . 'assets/css/lmu-admin.css',
		[],
		AC_LMU_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'ac_lmu_enqueue_admin_assets' );
