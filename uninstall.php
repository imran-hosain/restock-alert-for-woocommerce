<?php
/**
 * Fires only when the plugin is deleted via the Plugins screen
 * (not on simple deactivation). Drops the custom subscribers table
 * so we don't leave orphaned data behind on a store's database.
 *
 * @package RestockAlertForWooCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$table_name = $wpdb->prefix . 'rafw_subscribers';

// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table_name ) );
