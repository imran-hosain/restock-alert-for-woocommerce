<?php
/**
 * Handles the plugin's admin page: subscriber overview and
 * email template settings.
 *
 * @package RestockAlertForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RAFW_Admin {

	const PAGE_SLUG = 'restock-alert-for-woocommerce';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
	}

	/**
	 * Adds the admin page under WooCommerce's own menu, since this
	 * plugin is a WooCommerce extension, not a standalone tool.
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Restock Alerts', 'restock-alert-for-woocommerce' ),
			__( 'Restock Alerts', 'restock-alert-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Renders the admin page. Full subscriber list UI added on Day 6.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Restock Alerts', 'restock-alert-for-woocommerce' ); ?></h1>
			<p><?php esc_html_e( 'Subscriber list coming soon.', 'restock-alert-for-woocommerce' ); ?></p>
		</div>
		<?php
	}
}
