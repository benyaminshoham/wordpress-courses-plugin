<?php
/**
 * Template: Single Course Page
 *
 * Displays the full course — thumbnail, header, description, and all lessons
 * with their YouTube embeds. Only reached by users who have been granted access
 * (Courses_Access::check_access() runs first on template_redirect).
 *
 * Themes can override this template by placing single-course.php in their
 * root directory.
 *
 * @package Courses
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Set up the loop so all template tags (the_title, the_content, etc.) work
// correctly and any theme/plugin hooks that fire inside the loop are triggered.
if ( have_posts() ) :
	the_post();

	$course_id    = get_the_ID();
	$instructor   = get_post_meta( $course_id, '_course_instructor', true );
	$lessons_json = get_post_meta( $course_id, '_course_lessons', true );
	$lessons      = ! empty( $lessons_json ) ? json_decode( $lessons_json, true ) : array();

	if ( ! is_array( $lessons ) ) {
		$lessons = array();
	}

	$lesson_count = count( $lessons );
	?>

	<div class="courses-single">

		<?php // ── Featured thumbnail ── ?>
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="courses-thumbnail">
				<?php the_post_thumbnail( 'large' ); ?>
			</div>
		<?php endif; ?>

		<?php // ── Course header: title, instructor, lesson count ── ?>
		<div class="courses-header">
			<h1 class="courses-title"><?php the_title(); ?></h1>

			<div class="courses-meta">
				<?php if ( $instructor ) : ?>
					<span class="courses-instructor">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: instructor name */
								__( 'Instructor: %s', 'courses' ),
								$instructor
							)
						);
						?>
					</span>
				<?php endif; ?>

				<span class="courses-lesson-count">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of lessons */
							_n( '%d lesson', '%d lessons', $lesson_count, 'courses' ),
							$lesson_count
						)
					);
					?>
				</span>
			</div>
		</div>

		<?php // ── Course description (the post editor content) ── ?>
		<div class="courses-description">
			<?php the_content(); ?>
		</div>

		<?php // ── Lessons list ── ?>
		<?php if ( $lessons ) : ?>
			<div class="courses-lessons">
				<h2 class="courses-lessons-heading">
					<?php esc_html_e( 'Course Lessons', 'courses' ); ?>
				</h2>

				<?php foreach ( $lessons as $index => $lesson ) : ?>
					<?php
					$title       = ! empty( $lesson['title'] ) ? $lesson['title'] : '';
					$description = ! empty( $lesson['description'] ) ? $lesson['description'] : '';
					$youtube_url = ! empty( $lesson['youtube_url'] ) ? $lesson['youtube_url'] : '';
					$video_id    = $youtube_url ? Courses_Frontend::get_youtube_id( $youtube_url ) : '';
					$embed_url   = $video_id ? Courses_Frontend::get_embed_url( $video_id ) : '';
					?>
					<div class="courses-lesson" id="lesson-<?php echo esc_attr( $index + 1 ); ?>">

						<?php if ( $title ) : ?>
							<h3 class="courses-lesson-title">
								<?php echo esc_html( $title ); ?>
							</h3>
						<?php endif; ?>

						<?php if ( $embed_url ) : ?>
							<div class="courses-video-wrap">
								<iframe
									src="<?php echo esc_url( $embed_url ); ?>"
									title="<?php echo esc_attr( $title ? $title : __( 'Lesson video', 'courses' ) ); ?>"
									frameborder="0"
									allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
									allowfullscreen
								></iframe>
							</div>
						<?php endif; ?>

						<?php if ( $description ) : ?>
							<div class="courses-lesson-description">
								<?php echo wp_kses_post( wpautop( $description ) ); ?>
							</div>
						<?php endif; ?>

					</div><!-- .courses-lesson -->
				<?php endforeach; ?>

			</div><!-- .courses-lessons -->
		<?php endif; ?>

	</div><!-- .courses-single -->

<?php endif; ?>

<?php get_footer(); ?>
