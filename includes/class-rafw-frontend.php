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

	/**
	 * Loads the frontend CSS/JS, but only on single product pages —
	 * no reason to load it sitewide.
	 */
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

	/**
	 * Renders the "Notify me" form on out-of-stock product pages
	 * only. Hooked at priority 31, right after WooCommerce's own
	 * "out of stock" badge/availability text (priority 30), so the
	 * form reads as a direct response to that message.
	 */
	public function maybe_render_form() {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		// Only show for products that are actually out of stock
		// right now. A backordered or in-stock product has no need
		// for this form.
		if ( $product->is_in_stock() ) {
			return;
		}

		// Don't bother rendering anything for products that don't
		// support a meaningful "back in stock" event, e.g. external
		// or grouped products that don't track stock themselves.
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

	/**
	 * Handles the AJAX form submission: validates the email,
	 * stores the subscription. Full logic added on Day 3.
	 */
	public function handle_subscribe() {
		// Logic implemented on Day 3.
		wp_die();
	}
}
