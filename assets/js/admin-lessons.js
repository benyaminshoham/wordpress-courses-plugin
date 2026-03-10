/**
 * Courses Plugin — Lessons Repeater (Admin)
 *
 * Handles:
 *   - Drag-to-reorder lessons via jQuery UI Sortable.
 *   - Adding new lesson rows by cloning a hidden template element.
 *   - Removing existing lesson rows.
 *   - Re-indexing all name attributes after any structural change so the PHP
 *     $_POST array is always a clean, zero-based sequence.
 *
 * Depends on: jquery, jquery-ui-sortable
 *
 * @package Courses
 * @since   1.0.0
 */

/* global jQuery */
( function ( $ ) {
	'use strict';

	var $list    = $( '#courses-lessons-list' );
	var template = $( '#courses-lesson-template' ).html();

	// Running counter used as the index for newly added rows.
	// Starts at the current number of existing rows.
	var nextIndex = $list.find( '.courses-lesson-row' ).length;

	// ─── Drag-to-reorder ──────────────────────────────────────────────────────

	$list.sortable( {
		handle:      '.courses-lesson-handle',
		axis:        'y',
		placeholder: 'courses-lesson-row ui-sortable-placeholder',
		forcePlaceholderSize: true,
		update: function () {
			reindex();
		}
	} );

	// ─── Add new lesson ───────────────────────────────────────────────────────

	$( '#courses-add-lesson' ).on( 'click', function () {
		// Replace the __INDEX__ placeholder with the next available index.
		var html = template.replace( /__INDEX__/g, nextIndex );

		$list.append( html );
		nextIndex++;

		// Focus the title field of the new row for immediate input.
		$list.find( '.courses-lesson-row' ).last().find( 'input[type="text"]' ).trigger( 'focus' );
	} );

	// ─── Remove lesson (event delegation — works on dynamically added rows) ───

	$list.on( 'click', '.courses-remove-lesson', function () {
		$( this ).closest( '.courses-lesson-row' ).remove();
		reindex();
	} );

	// ─── Helpers ──────────────────────────────────────────────────────────────

	/**
	 * Rewrites the `name` attributes on every lesson row so they form a clean,
	 * sequential PHP array (courses_lessons[0], courses_lessons[1], …).
	 *
	 * Called after reordering and after removing a row.
	 */
	function reindex() {
		$list.find( '.courses-lesson-row' ).each( function ( i ) {
			$( this ).find( '[name]' ).each( function () {
				var currentName = $( this ).attr( 'name' );

				// Replace courses_lessons[OLD] with courses_lessons[NEW].
				var newName = currentName.replace(
					/courses_lessons\[[^\]]*\]/,
					'courses_lessons[' + i + ']'
				);

				$( this ).attr( 'name', newName );
			} );
		} );
	}

}( jQuery ) );
