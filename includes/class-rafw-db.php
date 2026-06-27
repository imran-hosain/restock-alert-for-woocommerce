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
	 * the same product, so a customer can't queue duplicate emails
	 * by submitting the form twice.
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

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE product_id = %d AND email = %s AND notified_at IS NULL',
				self::table(),
				$product_id,
				$email
			)
		);
	}

	/**
	 * Gets every pending (not yet notified) subscriber for a
	 * product, for use when sending restock emails.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function get_pending_subscribers_for_product( $product_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE product_id = %d AND notified_at IS NULL',
				self::table(),
				$product_id
			)
		);
	}

	/**
	 * Marks a subscriber row as notified, so the restock email is
	 * never sent to them twice for the same out-of-stock cycle.
	 *
	 * @param int $id Subscriber row ID.
	 */
	public static function mark_notified( $id ) {
		global $wpdb;

		$wpdb->update(
			self::table(),
			array( 'notified_at' => current_time( 'mysql' ) ),
			array( 'id' => (int) $id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Returns subscriber counts grouped by product, for the admin
	 * list table. Only counts pending (not yet notified) rows.
	 *
	 * @return array
	 */
	public static function get_subscriber_counts_by_product() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT product_id, COUNT(*) as subscriber_count FROM %i WHERE notified_at IS NULL GROUP BY product_id ORDER BY subscriber_count DESC',
				self::table()
			)
		);
	}
}
