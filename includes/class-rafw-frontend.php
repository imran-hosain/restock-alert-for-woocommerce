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
		add_action( 'wp_ajax_rafw_subscribe', array( $this, 'handle_subscribe' ) );
		add_action( 'wp_ajax_nopriv_rafw_subscribe', array( $this, 'handle_subscribe' ) );
	}

	/**
	 * Renders the "Notify me" form on out-of-stock product pages.
	 * Full markup added on Day 2.
	 */
	public function maybe_render_form() {
		// Logic implemented on Day 2.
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
