<?php
/**
 * Course access control: per-user allow-lists and WordPress action hooks for
 * external integrations (e.g. payment systems granting/revoking access).
 *
 * @package Courses
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Courses_Access
 *
 * Manages which users are allowed to view each course.
 *
 * Allowed user IDs are stored in the `_course_allowed_users` post meta as a
 * serialised array of integers. Two WordPress action hooks are exposed so that
 * external plugins or functions.php can grant or revoke access without touching
 * the database directly:
 *
 *   do_action( 'courses_grant_access',  $user_id, $course_id );
 *   do_action( 'courses_revoke_access', $user_id, $course_id );
 *
 * On every single-course page load the `template_redirect` hook checks access
 * and, if denied, renders the no-access template instead of the full course.
 *
 * @since 1.0.0
 */
class Courses_Access {

	/**
	 * Post meta key that stores the allowed user ID array.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const META_KEY = '_course_allowed_users';

	/**
	 * Registers all access-related hooks.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		add_action( 'courses_grant_access',  array( __CLASS__, 'grant_access' ), 10, 2 );
		add_action( 'courses_revoke_access', array( __CLASS__, 'revoke_access' ), 10, 2 );
		add_action( 'template_redirect',     array( __CLASS__, 'check_access' ) );
	}

	// -------------------------------------------------------------------------
	// Public API
	// -------------------------------------------------------------------------

	/**
	 * Returns true if the given user has access to the given course.
	 *
	 * Users who can edit the post (admins, editors, the post author) are always
	 * granted access regardless of the allow-list.
	 *
	 * @since 1.0.0
	 *
	 * @param int $user_id   WordPress user ID. 0 for logged-out visitors.
	 * @param int $course_id Course post ID.
	 * @return bool
	 */
	public static function has_access( $user_id, $course_id ) {
		// Admins / editors / post author always have access.
		if ( $user_id && current_user_can( 'edit_post', $course_id ) ) {
			return true;
		}

		if ( ! $user_id ) {
			return false;
		}

		return in_array( (int) $user_id, self::get_allowed_users( $course_id ), true );
	}

	/**
	 * Grants a user access to a course.
	 *
	 * Hooked to the `courses_grant_access` action so external code can call:
	 *
	 *   do_action( 'courses_grant_access', $user_id, $course_id );
	 *
	 * @since 1.0.0
	 *
	 * @param int $user_id   WordPress user ID.
	 * @param int $course_id Course post ID.
	 */
	public static function grant_access( $user_id, $course_id ) {
		$user_id   = (int) $user_id;
		$course_id = (int) $course_id;

		if ( ! $user_id || ! $course_id ) {
			return;
		}

		$allowed = self::get_allowed_users( $course_id );

		if ( in_array( $user_id, $allowed, true ) ) {
			return; // Already has access; nothing to do.
		}

		$allowed[] = $user_id;
		update_post_meta( $course_id, self::META_KEY, $allowed );
	}

	/**
	 * Revokes a user's access to a course.
	 *
	 * Hooked to the `courses_revoke_access` action so external code can call:
	 *
	 *   do_action( 'courses_revoke_access', $user_id, $course_id );
	 *
	 * @since 1.0.0
	 *
	 * @param int $user_id   WordPress user ID.
	 * @param int $course_id Course post ID.
	 */
	public static function revoke_access( $user_id, $course_id ) {
		$user_id   = (int) $user_id;
		$course_id = (int) $course_id;

		if ( ! $user_id || ! $course_id ) {
			return;
		}

		$allowed = self::get_allowed_users( $course_id );
		$allowed = array_values( array_diff( $allowed, array( $user_id ) ) );

		update_post_meta( $course_id, self::META_KEY, $allowed );
	}

	/**
	 * Returns the list of user IDs that are allowed to access a course.
	 *
	 * @since 1.0.0
	 *
	 * @param int $course_id Course post ID.
	 * @return int[] Array of user IDs. Empty array if none stored.
	 */
	public static function get_allowed_users( $course_id ) {
		$stored = get_post_meta( $course_id, self::META_KEY, true );

		if ( ! is_array( $stored ) ) {
			return array();
		}

		return array_map( 'intval', $stored );
	}

	// -------------------------------------------------------------------------
	// Template Guard
	// -------------------------------------------------------------------------

	/**
	 * Intercepts single course page requests and enforces the access check.
	 *
	 * If the current user does not have access, the no-access template is loaded
	 * and execution stops. No redirect is issued — the no-access view is served
	 * at the same URL with the theme header/footer intact.
	 *
	 * Hooked to `template_redirect` (fires before WordPress selects a template).
	 *
	 * @since 1.0.0
	 */
	public static function check_access() {
		if ( ! is_singular( 'course' ) ) {
			return;
		}

		$course_id = get_queried_object_id();
		$user_id   = get_current_user_id();

		if ( self::has_access( $user_id, $course_id ) ) {
			return;
		}

		// User lacks access — render the no-access template and stop.
		include COURSES_PATH . 'templates/no-access.php';
		exit;
	}
}
