<?php
/**
 * Plugin Uninstall
 *
 * Runs when the plugin is deleted via the WordPress admin (Plugins → Delete).
 * Removes all courses and their associated plugin meta from the database.
 *
 * This file is only executed by WordPress when a user explicitly deletes the
 * plugin. It is NOT called on deactivation.
 *
 * @package Courses
 * @since   1.0.0
 */

// Bail if not called by WordPress during uninstall.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Fetch all course post IDs (any status, no limit).
$course_ids = get_posts(
	array(
		'post_type'      => 'course',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);

// Permanently delete every course post and its associated meta.
foreach ( $course_ids as $id ) {
	wp_delete_post( (int) $id, true );
}
