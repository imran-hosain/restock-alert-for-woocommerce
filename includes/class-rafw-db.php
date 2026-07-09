<?php
/**
 * Database helper for the subscribers table. Centralizes every
 * query here so no other class writes raw SQL.
 *
 * @package RestockAlertForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RAFW_DB {

	/**
	 * Returns the fully-prefixed table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . RAFW_TABLE_NAME;
	}

	/**
	 * Inserts a new subscriber row. Skips the insert (and returns
	 * true) if this email already has a pending subscription for
	 * the same product.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $email      Subscriber email.
	 * @return bool
	 */
	public static function add_subscriber( $product_id, $email ) {
		global $wpdb;

		$existing = self::get_pending_subscription( $product_id, $email );

		if ( $existing ) {
			return true;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			self::table(),
			array(
				'product_id' => (int) $product_id,
				'email'      => $email,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s' )
		);

		return false !== $inserted;
	}

	/**
	 * Checks whether this email already has a not-yet-notified
	 * subscription for this product.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $email      Subscriber email.
	 * @return object|null
	 */
	public static function get_pending_subscription( $product_id, $email ) {
		global $wpdb;

		$table = esc_sql( self::table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT * FROM `{$table}` WHERE product_id = %d AND email = %s AND notified_at IS NULL",
				$product_id,
				$email
			)
		);
	}

	/**
	 * Gets every pending (not yet notified) subscriber for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function get_pending_subscribers_for_product( $product_id ) {
		global $wpdb;

		$table = esc_sql( self::table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT * FROM `{$table}` WHERE product_id = %d AND notified_at IS NULL",
				$product_id
			)
		);
	}

	/**
	 * Marks a subscriber row as notified.
	 *
	 * @param int $id Subscriber row ID.
	 */
	public static function mark_notified( $id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			self::table(),
			array( 'notified_at' => current_time( 'mysql' ) ),
			array( 'id' => (int) $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Returns subscriber counts grouped by product.
	 *
	 * @return array
	 */
	public static function get_subscriber_counts_by_product() {
		global $wpdb;

		$table = esc_sql( self::table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT product_id, COUNT(*) as subscriber_count FROM `{$table}` WHERE notified_at IS NULL GROUP BY product_id ORDER BY subscriber_count DESC"
			)
		);
	}
}