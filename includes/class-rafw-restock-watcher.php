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
	 * If the new status is "instock", emails every pending subscriber.
	 *
	 * @param int        $product_id Product ID.
	 * @param string     $status     New stock status.
	 * @param WC_Product $product    Product object.
	 */
	public function maybe_notify_subscribers( $product_id, $status, $product ) {
		if ( 'instock' !== $status ) {
			return;
		}

		$subscribers = RAFW_DB::get_pending_subscribers_for_product( $product_id );

		if ( empty( $subscribers ) ) {
			return;
		}

		foreach ( $subscribers as $subscriber ) {
			$this->send_restock_email( $subscriber, $product );
			RAFW_DB::mark_notified( $subscriber->id );
		}
	}

	/**
	 * Sends a restock notification email to a single subscriber.
	 *
	 * @param object     $subscriber Subscriber row from DB.
	 * @param WC_Product $product    Product object.
	 */
	private function send_restock_email( $subscriber, $product ) {
		$product_name = $product->get_name();
		$product_url  = get_permalink( $product->get_id() );
		$site_name    = get_bloginfo( 'name' );
		$to           = $subscriber->email;

		$subject = sprintf(
			/* translators: %1$s: product name, %2$s: site name */
			__( '%1$s is back in stock at %2$s', 'restock-alert-for-woocommerce' ),
			$product_name,
			$site_name
		);

		$message = sprintf(
			/* translators: %1$s: product name, %2$s: product URL, %3$s: site name */
			__(
				"Good news! %1\$s is back in stock.\n\nShop now: %2\$s\n\n-- %3\$s",
				'restock-alert-for-woocommerce'
			),
			$product_name,
			$product_url,
			$site_name
		);

		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			'From: ' . $site_name . ' <' . get_option( 'admin_email' ) . '>',
		);

		wp_mail( $to, $subject, $message, $headers );
	}
}