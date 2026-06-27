<?php
/**
 * Plugin Name:       Restock Alert for WooCommerce
 * Plugin URI:        https://imranhosain.com/plugins/restock-alert-for-woocommerce
 * Description:       Lets customers subscribe to be notified by email when an out-of-stock product is back in stock. Captures demand that would otherwise be lost.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Imran Hosain
 * Author URI:        https://imranhosain.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       restock-alert-for-woocommerce
 */

// Block direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RAFW_VERSION', '1.0.0' );
define( 'RAFW_PLUGIN_FILE', __FILE__ );
define( 'RAFW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RAFW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RAFW_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'RAFW_TABLE_NAME', 'rafw_subscribers' );

/**
 * Bails out (with an admin notice) if WooCommerce isn't active,
 * instead of fataling when WC classes/functions are missing.
 *
 * @return bool True if WooCommerce is active and we can proceed.
 */
function rafw_woocommerce_is_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * Shows an admin notice when WooCommerce is missing, since this
 * plugin has nothing useful to do without it.
 */
function rafw_missing_woocommerce_notice() {
	if ( rafw_woocommerce_is_active() ) {
		return;
	}
	?>
	<div class="notice notice-error">
		<p>
			<?php esc_html_e( 'Restock Alert for WooCommerce requires WooCommerce to be installed and active.', 'restock-alert-for-woocommerce' ); ?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'rafw_missing_woocommerce_notice' );

/**
 * Include required files. Only loaded when WooCommerce is active,
 * since every class here depends on WC product/order functions.
 */
function rafw_include_files() {
	if ( ! rafw_woocommerce_is_active() ) {
		return;
	}

	require_once RAFW_PLUGIN_DIR . 'includes/class-rafw-db.php';
	require_once RAFW_PLUGIN_DIR . 'includes/class-rafw-frontend.php';
	require_once RAFW_PLUGIN_DIR . 'includes/class-rafw-restock-watcher.php';
	require_once RAFW_PLUGIN_DIR . 'includes/class-rafw-admin.php';
}
add_action( 'plugins_loaded', 'rafw_include_files', 5 );

/**
 * Bootstrap the plugin once everything is loaded.
 */
function rafw_init() {
	if ( ! rafw_woocommerce_is_active() ) {
		return;
	}

	new RAFW_Frontend();
	new RAFW_Restock_Watcher();
	new RAFW_Admin();
}
add_action( 'plugins_loaded', 'rafw_init', 20 );

/**
 * Runs on plugin activation. Creates the custom subscribers table.
 * Using a custom table (rather than postmeta) because subscriber
 * data is relational and queried by product_id + notified status,
 * which a custom table indexes far more efficiently.
 */
function rafw_activate() {
	global $wpdb;

	require_once RAFW_PLUGIN_DIR . 'includes/class-rafw-db.php';

	$table_name      = $wpdb->prefix . RAFW_TABLE_NAME;
	$charset_collate = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$sql = "CREATE TABLE {$table_name} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		product_id BIGINT UNSIGNED NOT NULL,
		email VARCHAR(190) NOT NULL,
		created_at DATETIME NOT NULL,
		notified_at DATETIME NULL DEFAULT NULL,
		PRIMARY KEY  (id),
		KEY product_id (product_id),
		KEY email (email)
	) {$charset_collate};";

	dbDelta( $sql );
}
register_activation_hook( __FILE__, 'rafw_activate' );

/**
 * Runs on plugin deactivation. We intentionally do NOT drop the
 * subscribers table here — only on uninstall — so a temporary
 * deactivation never loses a store's subscriber list.
 */
function rafw_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'rafw_deactivate' );
