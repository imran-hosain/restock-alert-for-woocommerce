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

		/* Retrieve button style settings */
		$btn_bg       = RAFW_Admin::get_setting( 'btn_bg_color', '#720eec' );
		$btn_color    = RAFW_Admin::get_setting( 'btn_text_color', '#ffffff' );
		$btn_hover_bg = RAFW_Admin::get_setting( 'btn_hover_bg', '#5c0bbf' );
		$btn_hover_col= RAFW_Admin::get_setting( 'btn_text_hover', '#ffffff' );
		$btn_border_w = RAFW_Admin::get_setting( 'btn_border_width', 0 );
		$btn_border_c = RAFW_Admin::get_setting( 'btn_border_color', '#720eec' );
		$btn_radius   = RAFW_Admin::get_setting( 'btn_radius', 8 );
		$btn_fsize    = RAFW_Admin::get_setting( 'btn_font_size', 14 );
		$btn_fweight  = RAFW_Admin::get_setting( 'btn_font_weight', '600' );
		$btn_ffamily  = RAFW_Admin::get_setting( 'btn_font_family', 'inherit' );
		$btn_ttrans   = RAFW_Admin::get_setting( 'btn_text_transform', 'none' );
		$btn_boxshad  = RAFW_Admin::get_setting( 'btn_box_shadow', '0 2px 6px rgba(114, 14, 236, 0.25)' );
		$btn_pad_v    = RAFW_Admin::get_setting( 'btn_padding_v', 10 );
		$btn_pad_h    = RAFW_Admin::get_setting( 'btn_padding_h', 20 );
		$btn_mar_v    = RAFW_Admin::get_setting( 'btn_margin_v', 0 );
		$btn_mar_h    = RAFW_Admin::get_setting( 'btn_margin_h', 0 );
		$btn_text     = RAFW_Admin::get_setting( 'button_text', __( 'Notify Me', 'restock-alert-for-woocommerce' ) );

		$btn_style  = 'background:' . esc_attr( $btn_bg ) . ' !important;';
		$btn_style .= 'color:' . esc_attr( $btn_color ) . ' !important;';
		$btn_style .= 'border-radius:' . intval( $btn_radius ) . 'px !important;';
		$btn_style .= 'font-size:' . intval( $btn_fsize ) . 'px !important;';
		$btn_style .= 'font-weight:' . esc_attr( $btn_fweight ) . ' !important;';
		if ( $btn_ffamily && $btn_ffamily !== 'inherit' ) {
			$btn_style .= 'font-family:' . esc_attr( $btn_ffamily ) . ' !important;';
		}
		$btn_style .= 'text-transform:' . esc_attr( $btn_ttrans ) . ' !important;';
		if ( $btn_boxshad ) {
			$btn_style .= 'box-shadow:' . esc_attr( $btn_boxshad ) . ' !important;';
		}
		$btn_style .= 'padding:' . intval( $btn_pad_v ) . 'px ' . intval( $btn_pad_h ) . 'px !important;';
		$btn_style .= 'margin:' . intval( $btn_mar_v ) . 'px ' . intval( $btn_mar_h ) . 'px !important;';
		if ( $btn_border_w > 0 && $btn_border_c ) {
			$btn_style .= 'border:' . intval( $btn_border_w ) . 'px solid ' . esc_attr( $btn_border_c ) . ' !important;';
		} else {
			$btn_style .= 'border:none !important;';
		}
		?>
		<style>.rafw-notify-submit:hover:not(:disabled){background:<?php echo esc_attr( $btn_hover_bg ); ?> !important;color:<?php echo esc_attr( $btn_hover_col ); ?> !important;}</style>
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
				<button type="button" class="button rafw-notify-submit" style="<?php echo esc_attr( $btn_style ); ?>">
					<?php echo esc_html( $btn_text ); ?>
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