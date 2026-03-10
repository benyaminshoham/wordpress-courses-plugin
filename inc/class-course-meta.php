<?php
/**
 * Meta boxes for the Course post type: instructor field and lessons repeater.
 *
 * @package Courses
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Courses_Meta
 *
 * Manages two meta boxes on the course edit screen:
 *   1. "Course Details" — instructor name field.
 *   2. "Lessons"        — drag-to-reorder repeater of YouTube-embedded lessons.
 *
 * Lesson data is stored as a JSON-encoded array in the `_course_lessons` post meta key.
 * Instructor name is stored as a plain string in `_course_instructor`.
 *
 * @since 1.0.0
 */
class Courses_Meta {

	/**
	 * Registers meta box and save hooks.
	 *
	 * @since 1.0.0
	 */
	public static function init() {
		add_action( 'add_meta_boxes',        array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_course',      array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
	}

	/**
	 * Registers both meta boxes on the course edit screen.
	 *
	 * @since 1.0.0
	 */
	public static function add_meta_boxes() {
		add_meta_box(
			'courses_details',
			__( 'Course Details', 'courses' ),
			array( __CLASS__, 'render_details_box' ),
			'course',
			'side',
			'high'
		);

		add_meta_box(
			'courses_lessons',
			__( 'Lessons', 'courses' ),
			array( __CLASS__, 'render_lessons_box' ),
			'course',
			'normal',
			'high'
		);
	}

	/**
	 * Enqueues the lessons JS (jQuery UI Sortable) on the course edit screen only.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public static function enqueue_scripts( $hook_suffix ) {
		$screen = get_current_screen();

		if ( ! $screen || 'course' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_script( 'jquery-ui-sortable' );

		wp_enqueue_script(
			'courses-admin-lessons',
			COURSES_URL . 'assets/js/admin-lessons.js',
			array( 'jquery', 'jquery-ui-sortable' ),
			COURSES_VERSION,
			true
		);
	}

	// -------------------------------------------------------------------------
	// Render Methods
	// -------------------------------------------------------------------------

	/**
	 * Renders the Course Details meta box (instructor name field).
	 *
	 * @since 1.0.0
	 *
	 * @param WP_Post $post Current post object.
	 */
	public static function render_details_box( $post ) {
		wp_nonce_field( 'courses_save_details', 'courses_details_nonce' );

		$instructor = get_post_meta( $post->ID, '_course_instructor', true );
		?>
		<p>
			<label for="courses_instructor">
				<?php esc_html_e( 'Instructor Name', 'courses' ); ?>
			</label><br>
			<input
				type="text"
				id="courses_instructor"
				name="courses_instructor"
				value="<?php echo esc_attr( $instructor ); ?>"
				style="width:100%;"
				placeholder="<?php esc_attr_e( 'e.g. Jane Smith', 'courses' ); ?>"
			>
		</p>
		<?php
	}

	/**
	 * Renders the Lessons meta box with a drag-to-reorder repeater.
	 *
	 * Lessons are rendered from stored JSON. A hidden <script> template element
	 * is included so JS can clone it when adding new rows.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_Post $post Current post object.
	 */
	public static function render_lessons_box( $post ) {
		wp_nonce_field( 'courses_save_lessons', 'courses_lessons_nonce' );

		$lessons_json = get_post_meta( $post->ID, '_course_lessons', true );
		$lessons      = ! empty( $lessons_json ) ? json_decode( $lessons_json, true ) : array();

		if ( ! is_array( $lessons ) ) {
			$lessons = array();
		}
		?>
		<div id="courses-lessons-wrap">
			<div id="courses-lessons-list">
				<?php foreach ( $lessons as $index => $lesson ) : ?>
					<?php self::render_lesson_row( $index, $lesson ); ?>
				<?php endforeach; ?>
			</div>

			<p>
				<button type="button" id="courses-add-lesson" class="button">
					<?php esc_html_e( '+ Add Lesson', 'courses' ); ?>
				</button>
			</p>
		</div>

		<?php
		// Hidden template element cloned by JS when adding new rows.
		// Uses __INDEX__ as a placeholder replaced client-side.
		?>
		<script type="text/html" id="courses-lesson-template">
			<?php self::render_lesson_row( '__INDEX__', array() ); ?>
		</script>
		<?php
	}

	/**
	 * Renders a single lesson row inside the repeater.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string $index  Row index used as the form field array key.
	 * @param array      $lesson Lesson data: title, description, youtube_url.
	 */
	public static function render_lesson_row( $index, array $lesson ) {
		$title       = isset( $lesson['title'] ) ? $lesson['title'] : '';
		$description = isset( $lesson['description'] ) ? $lesson['description'] : '';
		$youtube_url = isset( $lesson['youtube_url'] ) ? $lesson['youtube_url'] : '';
		?>
		<div class="courses-lesson-row">
			<div class="courses-lesson-handle" title="<?php esc_attr_e( 'Drag to reorder', 'courses' ); ?>">
				<span class="dashicons dashicons-menu"></span>
			</div>

			<div class="courses-lesson-fields">
				<input
					type="text"
					name="courses_lessons[<?php echo esc_attr( $index ); ?>][title]"
					value="<?php echo esc_attr( $title ); ?>"
					placeholder="<?php esc_attr_e( 'Lesson title', 'courses' ); ?>"
					class="widefat"
				>
				<textarea
					name="courses_lessons[<?php echo esc_attr( $index ); ?>][description]"
					placeholder="<?php esc_attr_e( 'Lesson description (optional)', 'courses' ); ?>"
					rows="2"
					class="widefat"
				><?php echo esc_textarea( $description ); ?></textarea>
				<input
					type="url"
					name="courses_lessons[<?php echo esc_attr( $index ); ?>][youtube_url]"
					value="<?php echo esc_url( $youtube_url ); ?>"
					placeholder="<?php esc_attr_e( 'https://www.youtube.com/watch?v=...', 'courses' ); ?>"
					class="widefat"
				>
			</div>

			<button
				type="button"
				class="button courses-remove-lesson"
				aria-label="<?php esc_attr_e( 'Remove lesson', 'courses' ); ?>"
			>
				<?php esc_html_e( 'Remove', 'courses' ); ?>
			</button>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Save Handler
	// -------------------------------------------------------------------------

	/**
	 * Saves course meta box data when the post is saved.
	 *
	 * Handles both the details (instructor) and lessons nonces independently so
	 * each meta box can be submitted on its own without affecting the other.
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

		// ── Save instructor name ──────────────────────────────────────────────
		if (
			isset( $_POST['courses_details_nonce'] ) &&
			wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_POST['courses_details_nonce'] ) ),
				'courses_save_details'
			) &&
			current_user_can( 'edit_post', $post_id )
		) {
			$instructor = isset( $_POST['courses_instructor'] )
				? sanitize_text_field( wp_unslash( $_POST['courses_instructor'] ) )
				: '';

			update_post_meta( $post_id, '_course_instructor', $instructor );
		}

		// ── Save lessons ──────────────────────────────────────────────────────
		if (
			isset( $_POST['courses_lessons_nonce'] ) &&
			wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_POST['courses_lessons_nonce'] ) ),
				'courses_save_lessons'
			) &&
			current_user_can( 'edit_post', $post_id )
		) {
			$raw_lessons = isset( $_POST['courses_lessons'] )
				? (array) wp_unslash( $_POST['courses_lessons'] )
				: array();

			$lessons = array();

			foreach ( $raw_lessons as $lesson ) {
				if ( ! is_array( $lesson ) ) {
					continue;
				}

				$title       = sanitize_text_field( $lesson['title'] ?? '' );
				$description = sanitize_textarea_field( $lesson['description'] ?? '' );
				$youtube_url = esc_url_raw( $lesson['youtube_url'] ?? '' );

				// Skip completely empty rows.
				if ( '' === $title && '' === $youtube_url ) {
					continue;
				}

				$lessons[] = array(
					'title'       => $title,
					'description' => $description,
					'youtube_url' => $youtube_url,
				);
			}

			update_post_meta( $post_id, '_course_lessons', wp_json_encode( $lessons, JSON_UNESCAPED_UNICODE ) );
		}
	}
}
