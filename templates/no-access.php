<?php
/**
 * Template: No Access Page
 *
 * Rendered by Courses_Access::check_access() when the current user is not on
 * the course allow-list. Shows a teaser view (title + blurred thumbnail) and
 * a clear "you don't have access" message. Uses the active theme's header and
 * footer so the page looks consistent with the rest of the site.
 *
 * @package Courses
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

// Enqueue the frontend stylesheet manually — wp_enqueue_scripts has already
// fired by the time template_redirect runs, so we enqueue directly here.
// This is safe because get_header() → wp_head() fires after this point.
wp_enqueue_style(
	'courses-frontend',
	COURSES_URL . 'assets/css/frontend.css',
	array(),
	COURSES_VERSION
);

get_header();

// Call the_post() to set up the loop context so template tags work correctly.
if ( have_posts() ) :
	the_post();
	?>

	<div class="courses-no-access">

		<?php // ── Blurred teaser thumbnail ── ?>
		<?php if ( has_post_thumbnail() ) : ?>
			<div class="courses-no-access-thumbnail">
				<?php the_post_thumbnail( 'large' ); ?>
			</div>
		<?php endif; ?>

		<div class="courses-no-access-content">

			<h1 class="courses-no-access-title"><?php the_title(); ?></h1>

			<div class="courses-no-access-message">
				<p>
					<?php esc_html_e( "You don't have access to this course.", 'courses' ); ?>
				</p>
			</div>

		</div><!-- .courses-no-access-content -->

	</div><!-- .courses-no-access -->

<?php endif; ?>

<?php get_footer(); ?>
