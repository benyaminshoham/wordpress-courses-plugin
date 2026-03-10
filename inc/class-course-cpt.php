<?php
/**
 * Registers the Course custom post type.
 *
 * @package Courses
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Courses_CPT
 *
 * Handles registration of the 'course' custom post type with its labels,
 * capabilities, and rewrite settings.
 *
 * @since 1.0.0
 */
class Courses_CPT {

	/**
	 * Hooks the CPT registration into the WordPress 'init' action.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers the 'course' custom post type.
	 *
	 * @since 1.0.0
	 */
	public static function register() {
		$labels = array(
			'name'               => _x( 'Courses', 'post type general name', 'courses' ),
			'singular_name'      => _x( 'Course', 'post type singular name', 'courses' ),
			'add_new'            => __( 'Add New', 'courses' ),
			'add_new_item'       => __( 'Add New Course', 'courses' ),
			'edit_item'          => __( 'Edit Course', 'courses' ),
			'new_item'           => __( 'New Course', 'courses' ),
			'view_item'          => __( 'View Course', 'courses' ),
			'search_items'       => __( 'Search Courses', 'courses' ),
			'not_found'          => __( 'No courses found.', 'courses' ),
			'not_found_in_trash' => __( 'No courses found in Trash.', 'courses' ),
			'menu_name'          => __( 'Courses', 'courses' ),
			'all_items'          => __( 'All Courses', 'courses' ),
		);

		$args = array(
			'labels'             => $labels,
			'description'        => __( 'Online courses with YouTube-embedded lessons.', 'courses' ),
			'public'             => true,
			'show_in_menu'       => true,
			'menu_icon'          => 'dashicons-welcome-learn-more',
			'menu_position'      => 20,
			'supports'           => array( 'title', 'editor', 'thumbnail' ),
			'has_archive'        => true,
			'rewrite'            => array( 'slug' => 'courses' ),
			'show_in_rest'       => true,
		);

		register_post_type( 'course', $args );
	}
}
