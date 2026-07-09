<?php
/**
 * Fires only when the plugin is deleted via the Plugins screen.
 * Drops the custom subscribers table so we don't leave orphaned
 * data behind on a store's database.
 *
 * @package RestockAlertForWooCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$rafw_table_name = $wpdb->prefix . 'rafw_subscribers';

// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $rafw_table_name ) . '`' );