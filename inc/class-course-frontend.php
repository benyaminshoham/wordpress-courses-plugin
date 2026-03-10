<?php
/**
 * Frontend rendering for courses: template override and asset enqueueing.
 *
 * @package Courses
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Courses_Frontend
 *
 * Handles two frontend concerns:
 *   1. Template override  — swaps WordPress's default single-post template for
 *      the plugin's single-course.php (unless the active theme provides one).
 *   2. Asset enqueueing   — loads frontend.css on course pages only.
 *
 * Also provides static helpers used in the templates:
 *   - get_youtube_id()  — extracts an 11-character video ID from any YouTube URL.
 *   - get_embed_url()   — builds a privacy-enhanced (nocookie) embed URL.
 *
 * @since 1.0.0
 */
class Courses_Frontend {

	/**
	 * Registers frontend hooks.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		add_filter( 'template_include',  array( __CLASS__, 'template_include' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Swaps in the plugin's single-course template unless the theme provides one.
	 *
	 * Template lookup order:
	 *   1. {active-theme}/single-course.php
	 *   2. {plugin}/templates/single-course.php  ← fallback
	 *
	 * Note: the no-access template is loaded directly by Courses_Access before
	 * this filter runs (via template_redirect), so it never reaches here.
	 *
	 * @since 1.0.0
	 *
	 * @param string $template Absolute path to the template WordPress selected.
	 * @return string Absolute path to the template that should be used.
	 */
	public static function template_include( $template ) {
		if ( ! is_singular( 'course' ) ) {
			return $template;
		}

		// Honour a theme-level override first.
		$theme_template = locate_template( 'single-course.php' );
		if ( $theme_template ) {
			return $theme_template;
		}

		return COURSES_PATH . 'templates/single-course.php';
	}

	/**
	 * Enqueues the frontend stylesheet on single course pages.
	 *
	 * @since 1.0.0
	 */
	public static function enqueue_assets() {
		if ( ! is_singular( 'course' ) ) {
			return;
		}

		wp_enqueue_style(
			'courses-frontend',
			COURSES_URL . 'assets/css/frontend.css',
			array(),
			COURSES_VERSION
		);
	}

	// -------------------------------------------------------------------------
	// Template Helpers
	// -------------------------------------------------------------------------

	/**
	 * Extracts the 11-character YouTube video ID from a URL.
	 *
	 * Supports the following URL formats:
	 *   - https://www.youtube.com/watch?v=VIDEO_ID
	 *   - https://youtu.be/VIDEO_ID
	 *   - https://www.youtube.com/embed/VIDEO_ID
	 *   - https://www.youtube-nocookie.com/embed/VIDEO_ID
	 *
	 * @since 1.0.0
	 *
	 * @param string $url YouTube URL.
	 * @return string The 11-character video ID, or an empty string on failure.
	 */
	public static function get_youtube_id( $url ) {
		$pattern = '/(?:youtube(?:-nocookie)?\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/';

		if ( preg_match( $pattern, $url, $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	/**
	 * Returns the privacy-enhanced YouTube embed URL for a given video ID.
	 *
	 * Uses youtube-nocookie.com to prevent YouTube from setting tracking cookies
	 * until the user actually plays the video.
	 *
	 * @since 1.0.0
	 *
	 * @param string $video_id 11-character YouTube video ID.
	 * @return string Full embed URL.
	 */
	public static function get_embed_url( $video_id ) {
		return 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $video_id );
	}
}
