/**
 * Courses Plugin — Allowed Users Search (Admin)
 *
 * Powers the "Course Access — Allowed Users" meta box:
 *   - Live user search with a 300 ms debounce (AJAX to courses_search_users).
 *   - Clicking a result adds the user to the allow-list (visual row + hidden input).
 *   - Clicking × removes a user from the list.
 *   - Prevents adding the same user twice.
 *   - Closes the dropdown when the user clicks outside the search area.
 *
 * Depends on: jquery
 * Localized data: coursesAdmin.ajaxUrl, coursesAdmin.nonce, coursesAdmin.i18n.*
 *
 * @package Courses
 * @since   1.0.0
 */

/* global jQuery, coursesAdmin */
( function ( $ ) {
	'use strict';

	var $searchInput = $( '#courses-user-search' );
	var $results     = $( '#courses-user-search-results' );
	var $userList    = $( '#courses-allowed-users-list' );
	var searchTimer;

	// ─── Live search ──────────────────────────────────────────────────────────

	$searchInput.on( 'input', function () {
		clearTimeout( searchTimer );

		var query = $( this ).val().trim();

		if ( query.length < 2 ) {
			closeDropdown();
			return;
		}

		// Debounce: wait until the user pauses typing.
		searchTimer = setTimeout( function () {
			doSearch( query );
		}, 300 );
	} );

	// ─── Close dropdown when clicking outside ─────────────────────────────────

	$( document ).on( 'click', function ( e ) {
		if ( ! $( e.target ).closest( '#courses-user-search-wrap' ).length ) {
			closeDropdown();
		}
	} );

	// ─── Add user from dropdown result ────────────────────────────────────────

	$results.on( 'click', '.courses-search-result-item', function () {
		var user = $( this ).data( 'user' );
		addUser( user );
		closeDropdown();
		$searchInput.val( '' );
	} );

	// ─── Remove user (delegated — works for items added dynamically) ──────────

	$userList.on( 'click', '.courses-remove-user', function () {
		$( this ).closest( 'li' ).remove();
	} );

	// ─── AJAX search ──────────────────────────────────────────────────────────

	/**
	 * Sends a search request to the server and renders the results dropdown.
	 *
	 * @param {string} query Search string (at least 2 characters).
	 */
	function doSearch( query ) {
		$.post(
			coursesAdmin.ajaxUrl,
			{
				action: 'courses_search_users',
				nonce:  coursesAdmin.nonce,
				search: query
			},
			function ( response ) {
				$results.empty();

				if ( ! response.success ) {
					closeDropdown();
					return;
				}

				if ( ! response.data.length ) {
					$results
						.append(
							$( '<div class="courses-search-no-results">' )
								.text( coursesAdmin.i18n.noResults )
						)
						.show();
					return;
				}

				$.each( response.data, function ( i, user ) {
					var $item = $( '<div>' )
						.addClass( 'courses-search-result-item' )
						.attr( 'role', 'option' )
						.attr( 'tabindex', '0' )
						.text( user.name + ' (' + user.email + ')' )
						.data( 'user', user );

					$results.append( $item );
				} );

				$results.show();
			}
		);
	}

	// ─── Helpers ──────────────────────────────────────────────────────────────

	/**
	 * Adds a user to the allowed-users list if not already present.
	 *
	 * Creates both the visible list item and the hidden input that carries the
	 * user ID through the form submission.
	 *
	 * @param {{ id: number, name: string, email: string }} user User object from AJAX.
	 */
	function addUser( user ) {
		// Prevent duplicates.
		if ( $userList.find( '[data-user-id="' + user.id + '"]' ).length ) {
			return;
		}

		var $li = $( '<li>' )
			.attr( 'data-user-id', user.id )
			.append(
				$( '<input>' )
					.attr( {
						type:  'hidden',
						name:  'courses_allowed_users[]',
						value: user.id
					} )
			)
			.append(
				$( '<span>' )
					.addClass( 'courses-user-name' )
					.append( document.createTextNode( user.name + ' ' ) )
					.append( $( '<small>' ).text( '(' + user.email + ')' ) )
			)
			.append(
				$( '<button>' )
					.attr( {
						type:       'button',
						'aria-label': coursesAdmin.i18n.removeUser
					} )
					.addClass( 'courses-remove-user button-link' )
					.text( '\u00d7' ) // ×
			);

		$userList.append( $li );
	}

	/**
	 * Hides and empties the search results dropdown.
	 */
	function closeDropdown() {
		$results.empty().hide();
	}

}( jQuery ) );
