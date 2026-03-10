<?php
/**
 * WooCommerce integration for the Courses plugin.
 *
 * Links a WooCommerce product to a course post. When a customer completes
 * payment the buyer's access is granted automatically. On the thank-you page
 * they are redirected straight to the course they purchased.
 *
 * This class is only initialised when WooCommerce is active.
 *
 * @package Courses
 * @since   1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Courses_WooCommerce
 *
 * Provides:
 *   - A "WooCommerce Product" field on the course edit screen so each course
 *     can be linked to a WooCommerce product by its product ID.
 *   - Access grant on `woocommerce_payment_complete` — fires reliably for all
 *     payment methods and covers manual / gateway-callback orders.
 *   - One-time redirect on `woocommerce_thankyou` — sends the buyer directly
 *     to the course page after checkout. A transient prevents the redirect from
 *     triggering again if the customer revisits the thank-you URL.
 *
 * @since 1.1.0
 */
class Courses_WooCommerce {

	/**
	 * Post meta key that stores the linked WooCommerce product ID on a course.
	 *
	 * @since 1.1.0
	 * @var   string
	 */
	const PRODUCT_META_KEY = '_course_product_id';

	/**
	 * Registers WooCommerce hooks. Bails silently if WooCommerce is not active.
	 *
	 * @since 1.1.0
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_action( 'add_meta_boxes',              array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_course',            array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'grant_access_on_payment' ) );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'grant_access_on_payment' ) );
		add_action( 'woocommerce_thankyou',        array( __CLASS__, 'redirect_to_course' ), 5 );
	}

	// -------------------------------------------------------------------------
	// Admin meta box — link a product to the course
	// -------------------------------------------------------------------------

	/**
	 * Registers the WooCommerce meta box on the course edit screen.
	 *
	 * @since 1.1.0
	 */
	public static function add_meta_box() {
		add_meta_box(
			'courses_woocommerce',
			__( 'WooCommerce Integration', 'courses' ),
			array( __CLASS__, 'render_meta_box' ),
			'course',
			'side',
			'default'
		);
	}

	/**
	 * Renders the WooCommerce meta box.
	 *
	 * Shows a single product ID input. When a product ID is set and a customer
	 * purchases that product, they are automatically granted access to this course.
	 *
	 * @since 1.1.0
	 *
	 * @param WP_Post $post Current course post.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'courses_save_wc', 'courses_wc_nonce' );

		$product_id = get_post_meta( $post->ID, self::PRODUCT_META_KEY, true );
		?>
		<p>
			<label for="courses_product_id">
				<?php esc_html_e( 'Linked Product ID', 'courses' ); ?>
			</label><br>
			<input
				type="number"
				id="courses_product_id"
				name="courses_product_id"
				value="<?php echo esc_attr( $product_id ); ?>"
				min="1"
				step="1"
				style="width:100%;"
				placeholder="<?php esc_attr_e( 'e.g. 123', 'courses' ); ?>"
			>
		</p>
		<p class="description">
			<?php esc_html_e( 'Enter the WooCommerce product ID that grants access to this course on purchase.', 'courses' ); ?>
		</p>
		<?php

		// Show a direct link to the product if one is set.
		if ( $product_id ) {
			$edit_url = get_edit_post_link( (int) $product_id );
			if ( $edit_url ) {
				echo '<p><a href="' . esc_url( $edit_url ) . '" target="_blank">';
				esc_html_e( 'Edit linked product →', 'courses' );
				echo '</a></p>';
			}
		}
	}

	/**
	 * Saves the linked product ID when the course post is saved.
	 *
	 * @since 1.1.0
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
			! isset( $_POST['courses_wc_nonce'] ) ||
			! wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_POST['courses_wc_nonce'] ) ),
				'courses_save_wc'
			)
		) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$product_id = isset( $_POST['courses_product_id'] )
			? absint( $_POST['courses_product_id'] )
			: 0;

		if ( $product_id ) {
			update_post_meta( $post_id, self::PRODUCT_META_KEY, $product_id );
		} else {
			delete_post_meta( $post_id, self::PRODUCT_META_KEY );
		}
	}

	// -------------------------------------------------------------------------
	// Access grant
	// -------------------------------------------------------------------------

	/**
	 * Grants course access when an order's payment is completed.
	 *
	 * Hooked to both `woocommerce_payment_complete` (covers card/PayPal/gateway
	 * callbacks) and `woocommerce_order_status_completed` (covers manual status
	 * changes by admins and cash-on-delivery orders).
	 *
	 * Guest purchases (no user account) are skipped — the buyer must be logged in.
	 *
	 * @since 1.1.0
	 *
	 * @param int $order_id WooCommerce order ID.
	 */
	public static function grant_access_on_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		$user_id = (int) $order->get_user_id();

		if ( ! $user_id ) {
			return; // Guest checkout — no WP user to grant access to.
		}

		foreach ( $order->get_items() as $item ) {
			$course_id = self::get_course_by_product( (int) $item->get_product_id() );

			if ( $course_id ) {
				Courses_Access::grant_access( $user_id, $course_id );
			}
		}
	}

	// -------------------------------------------------------------------------
	// Post-purchase redirect
	// -------------------------------------------------------------------------

	/**
	 * Redirects the buyer to the course page on the WooCommerce thank-you screen.
	 *
	 * A transient keyed to the order ID prevents the redirect from firing again
	 * if the customer revisits or refreshes the thank-you URL later.
	 *
	 * When an order contains multiple courses, the buyer is redirected to the
	 * first matched course.
	 *
	 * @since 1.1.0
	 *
	 * @param int $order_id WooCommerce order ID.
	 */
	public static function redirect_to_course( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// Only redirect once — guard against page refreshes.
		$transient_key = 'courses_redirected_' . $order_id;

		if ( get_transient( $transient_key ) ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			$course_id = self::get_course_by_product( (int) $item->get_product_id() );

			if ( ! $course_id ) {
				continue;
			}

			$course_url = get_permalink( $course_id );

			if ( ! $course_url ) {
				continue;
			}

			// Mark as redirected for 24 hours so refreshes don't loop.
			set_transient( $transient_key, true, DAY_IN_SECONDS );

			wp_safe_redirect( $course_url );
			exit;
		}
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Returns the course post ID linked to a given WooCommerce product ID.
	 *
	 * @since 1.1.0
	 *
	 * @param int $product_id WooCommerce product ID.
	 * @return int Course post ID, or 0 if no course is linked to this product.
	 */
	private static function get_course_by_product( $product_id ) {
		if ( ! $product_id ) {
			return 0;
		}

		$courses = get_posts(
			array(
				'post_type'      => 'course',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => self::PRODUCT_META_KEY,
						'value'   => $product_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		return ! empty( $courses ) ? (int) $courses[0] : 0;
	}
}
