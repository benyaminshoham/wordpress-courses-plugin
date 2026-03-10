<?php
/**
 * Plugin Name: Courses
 * Description: Digital course management plugin. Presents courses with YouTube-embedded lessons and controls per-user access. No payment processing included.
 * Version:     1.1.0
 * Author:      Onyx WP
 * License:     GPL-2.0-or-later
 * Text Domain: courses
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package Courses
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin version.
 *
 * @since 1.0.0
 * @var string
 */
define( 'COURSES_VERSION', '1.1.0' );

/**
 * Absolute path to the plugin directory (with trailing slash).
 *
 * @since 1.0.0
 * @var string
 */
define( 'COURSES_PATH', plugin_dir_path( __FILE__ ) );

/**
 * URL to the plugin directory (with trailing slash).
 *
 * @since 1.0.0
 * @var string
 */
define( 'COURSES_URL', plugin_dir_url( __FILE__ ) );

// Load all plugin classes.
require_once COURSES_PATH . 'inc/class-course-cpt.php';
require_once COURSES_PATH . 'inc/class-course-meta.php';
require_once COURSES_PATH . 'inc/class-course-access.php';
require_once COURSES_PATH . 'inc/class-course-admin.php';
require_once COURSES_PATH . 'inc/class-course-frontend.php';
require_once COURSES_PATH . 'inc/class-course-woocommerce.php';

add_action( 'plugins_loaded', 'courses_init' );

/**
 * Initialises all plugin components after all plugins are loaded.
 *
 * @since 1.0.0
 */
function courses_init() {
	Courses_CPT::init();
	Courses_Meta::init();
	Courses_Access::init();
	Courses_Admin::init();
	Courses_Frontend::init();
	Courses_WooCommerce::init();
}

register_activation_hook( __FILE__, 'courses_activate' );

/**
 * Runs on plugin activation.
 *
 * Registers the CPT so its rewrite slug exists, then flushes rewrite rules
 * so course permalinks work immediately without a manual settings save.
 *
 * @since 1.0.0
 */
function courses_activate() {
	Courses_CPT::register();
	flush_rewrite_rules();
}
