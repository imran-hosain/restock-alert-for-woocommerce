<?php
/**
 * Watches for products going back in stock, and triggers restock
 * emails to pending subscribers when that happens.
 *
 * @package RestockAlertForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RAFW_Restock_Watcher {

	public function __construct() {
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'maybe_notify_subscribers' ), 10, 3 );
	}

	/**
	 * Fires whenever WooCommerce updates a product's stock status.
	 * Checks if it just went from out-of-stock to in-stock, and if
	 * so, emails every pending subscriber. Full logic added on Day 4-5.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $status     New stock status.
	 * @param object $product    Product object.
	 */
	public function maybe_notify_subscribers( $product_id, $status, $product ) {
		// Logic implemented on Day 4-5.
	}
}
