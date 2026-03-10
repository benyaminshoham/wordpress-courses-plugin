<?php
/**
 * Admin UI for managing per-course access: the Allowed Users meta box and
 * the AJAX-powered user search that powers it.
 *
 * @package Courses
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Courses_Admin
 *
 * Adds the "Course Access — Allowed Users" meta box to the course edit screen.
 * Admins can search for existing WordPress users by name or email and add them
 * to the course allow-list, or remove them, without leaving the edit screen.
 *
 * The meta box saves user IDs as an array into `_course_allowed_users` post meta
 * (managed by Courses_Access). It also registers an AJAX handler for the live
 * user search field.
 *
 * @since 1.0.0
 */
class Courses_Admin {

	/**
	 * Registers all admin-side hooks.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		add_action( 'add_meta_boxes',                          array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_course',                        array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts',                   array( __CLASS__, 'enqueue_scripts' ) );
		add_action( 'wp_ajax_courses_search_users',            array( __CLASS__, 'ajax_search_users' ) );
	}

	/**
	 * Registers the Allowed Users meta box on the course edit screen.
	 *
	 * @since 1.0.0
	 */
	public static function add_meta_box() {
		add_meta_box(
			'courses_allowed_users',
			__( 'Course Access — Allowed Users', 'courses' ),
			array( __CLASS__, 'render_meta_box' ),
			'course',
			'side',
			'default'
		);
	}

	/**
	 * Enqueues admin CSS and the user-search JS on the course edit screen only.
	 *
	 * Passes the AJAX URL and a fresh nonce to the script via `wp_localize_script`.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public static function enqueue_scripts( $hook_suffix ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$screen = get_current_screen();

		if ( ! $screen || 'course' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style(
			'courses-admin',
			COURSES_URL . 'assets/css/admin.css',
			array(),
			COURSES_VERSION
		);

		wp_enqueue_script(
			'courses-admin-users',
			COURSES_URL . 'assets/js/admin-users.js',
			array( 'jquery' ),
			COURSES_VERSION,
			true
		);

		wp_localize_script(
			'courses-admin-users',
			'coursesAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'courses_search_users' ),
				/* translators: placeholder text for the user search input */
				'i18n'    => array(
					'searchPlaceholder' => __( 'Search by name or email…', 'courses' ),
					'noResults'         => __( 'No users found.', 'courses' ),
					'removeUser'        => __( 'Remove user', 'courses' ),
					'alreadyAdded'      => __( 'User already added.', 'courses' ),
				),
			)
		);
	}

	/**
	 * Renders the Allowed Users meta box.
	 *
	 * Displays the current allow-list with remove buttons and a live search
	 * field for adding new users.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_Post $post Current post object.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'courses_save_allowed_users', 'courses_allowed_users_nonce' );

		$allowed_ids = Courses_Access::get_allowed_users( $post->ID );
		?>
		<div id="courses-allowed-users-wrap">

			<p class="description">
				<?php esc_html_e( 'Users in this list can view the course.', 'courses' ); ?>
			</p>

			<?php // ── Live search ── ?>
			<div id="courses-user-search-wrap">
				<input
					type="text"
					id="courses-user-search"
					placeholder="<?php esc_attr_e( 'Search by name or email…', 'courses' ); ?>"
					autocomplete="off"
					style="width:100%;margin-bottom:2px;"
				>
				<div id="courses-user-search-results" role="listbox" aria-label="<?php esc_attr_e( 'User search results', 'courses' ); ?>"></div>
			</div>

			<?php // ── Current allowed users list ── ?>
			<ul id="courses-allowed-users-list">
				<?php foreach ( $allowed_ids as $user_id ) : ?>
					<?php
					$user = get_userdata( $user_id );
					if ( ! $user ) {
						continue;
					}
					?>
					<li data-user-id="<?php echo esc_attr( $user_id ); ?>">
						<input
							type="hidden"
							name="courses_allowed_users[]"
							value="<?php echo esc_attr( $user_id ); ?>"
						>
						<span class="courses-user-name">
							<?php echo esc_html( $user->display_name ); ?>
							<small>(<?php echo esc_html( $user->user_email ); ?>)</small>
						</span>
						<button
							type="button"
							class="courses-remove-user button-link"
							aria-label="<?php esc_attr_e( 'Remove user', 'courses' ); ?>"
						>&times;</button>
					</li>
				<?php endforeach; ?>
			</ul>

		</div>
		<?php
	}

	/**
	 * Saves the allowed users list when the course post is saved.
	 *
	 * @since 1.0.0
	 *
	 * @param int     $post_id Post ID being saved.
	 * @param WP_Post $post    Post object being saved.
	 */
	public static function save_meta( $post_id, $post ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if (
			! isset( $_POST['courses_allowed_users_nonce'] ) ||
			! wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_POST['courses_allowed_users_nonce'] ) ),
				'courses_save_allowed_users'
			)
		) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw_ids       = isset( $_POST['courses_allowed_users'] )
			? (array) $_POST['courses_allowed_users']
			: array();

		// Cast to int and strip zeros (invalid IDs).
		$allowed_users = array_values( array_filter( array_map( 'absint', $raw_ids ) ) );

		update_post_meta( $post_id, Courses_Access::META_KEY, $allowed_users );
	}

	// -------------------------------------------------------------------------
	// AJAX Handlers
	// -------------------------------------------------------------------------

	/**
	 * AJAX handler: searches WordPress users by display name, email, or login.
	 *
	 * Requires a valid nonce and `edit_posts` capability. Accepts a `search`
	 * POST parameter (minimum 2 characters). Returns up to 10 matches as JSON:
	 *
	 *   { success: true, data: [{ id, name, email }, ...] }
	 *
	 * @since 1.0.0
	 */
	public static function ajax_search_users() {
		check_ajax_referer( 'courses_search_users', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'courses' ) );
		}

		$search = isset( $_POST['search'] )
			? sanitize_text_field( wp_unslash( $_POST['search'] ) )
			: '';

		if ( strlen( $search ) < 2 ) {
			wp_send_json_success( array() );
		}

		$user_query = new WP_User_Query(
			array(
				'search'         => '*' . $search . '*',
				'search_columns' => array( 'display_name', 'user_email', 'user_login' ),
				'number'         => 10,
				'fields'         => array( 'ID', 'display_name', 'user_email' ),
			)
		);

		$users = array();
		foreach ( $user_query->get_results() as $user ) {
			$users[] = array(
				'id'    => (int) $user->ID,
				'name'  => $user->display_name,
				'email' => $user->user_email,
			);
		}

		wp_send_json_success( $users );
	}
}
