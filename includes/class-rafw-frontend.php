<?php
/**
 * Handles the customer-facing "Notify me" form on out-of-stock
 * product pages, and the AJAX submission that saves it.
 *
 * @package RestockAlertForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RAFW_Frontend {

	public function __construct() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'maybe_render_form' ), 31 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_rafw_subscribe', array( $this, 'handle_subscribe' ) );
		add_action( 'wp_ajax_nopriv_rafw_subscribe', array( $this, 'handle_subscribe' ) );
	}

	public function enqueue_assets() {
		if ( ! is_product() ) {
			return;
		}

		wp_enqueue_style(
			'rafw-frontend',
			RAFW_PLUGIN_URL . 'assets/frontend.css',
			array(),
			RAFW_VERSION
		);

		wp_enqueue_script(
			'rafw-frontend',
			RAFW_PLUGIN_URL . 'assets/frontend.js',
			array( 'jquery' ),
			RAFW_VERSION,
			true
		);

		wp_localize_script(
			'rafw-frontend',
			'rafwData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'rafw_subscribe_nonce' ),
				'i18n'    => array(
					'invalidEmail' => __( 'Please enter a valid email address.', 'restock-alert-for-woocommerce' ),
					'genericError' => __( 'Something went wrong. Please try again.', 'restock-alert-for-woocommerce' ),
				),
			)
		);
	}

	public function maybe_render_form() {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		if ( $product->is_in_stock() ) {
			return;
		}

		if ( ! $product->managing_stock() && ! in_array( $product->get_type(), array( 'simple', 'variable' ), true ) ) {
			return;
		}

		$product_id = $product->get_id();
		?>
		<div class="rafw-notify-form" data-product-id="<?php echo esc_attr( $product_id ); ?>">
			<p class="rafw-notify-intro">
				<?php esc_html_e( 'This product is currently out of stock. Enter your email and we will let you know as soon as it is back.', 'restock-alert-for-woocommerce' ); ?>
			</p>

			<div class="rafw-notify-fields">
				<input
					type="email"
					class="rafw-notify-email"
					placeholder="<?php esc_attr_e( 'Your email address', 'restock-alert-for-woocommerce' ); ?>"
				/>
				<button type="button" class="button rafw-notify-submit">
					<?php esc_html_e( 'Notify Me', 'restock-alert-for-woocommerce' ); ?>
				</button>
			</div>

			<p class="rafw-notify-message" role="status" aria-live="polite"></p>
		</div>
		<?php
	}

	public function handle_subscribe() {
		check_ajax_referer( 'rafw_subscribe_nonce', 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

		if ( ! $product_id || ! get_post( $product_id ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid product.', 'restock-alert-for-woocommerce' ) )
			);
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Please enter a valid email address.', 'restock-alert-for-woocommerce' ) )
			);
		}

		$product = wc_get_product( $product_id );

		if ( ! $product || $product->is_in_stock() ) {
			wp_send_json_error(
				array( 'message' => __( 'This product is already in stock.', 'restock-alert-for-woocommerce' ) )
			);
		}

		$saved = RAFW_DB::add_subscriber( $product_id, $email );

		if ( ! $saved ) {
			wp_send_json_error(
				array( 'message' => __( 'Something went wrong. Please try again.', 'restock-alert-for-woocommerce' ) )
			);
		}

		wp_send_json_success(
			array( 'message' => __( "You're on the list! We'll email you as soon as this is back in stock.", 'restock-alert-for-woocommerce' ) )
		);
	}
}