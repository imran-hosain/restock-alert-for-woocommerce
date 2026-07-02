<?php
/**
 * Handles the plugin's admin page: subscriber overview.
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
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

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

	public function enqueue_assets( $hook ) {
		if ( 'woocommerce_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_add_inline_style(
			'woocommerce_admin_styles',
			'
			.rafw-table { border-collapse: collapse; width: 100%; margin-top: 16px; }
			.rafw-table th, .rafw-table td { padding: 10px 14px; text-align: left; border-bottom: 1px solid #f0f0f1; font-size: 13px; }
			.rafw-table th { background: #f6f7f7; font-weight: 600; color: #1d2327; }
			.rafw-table tr:hover td { background: #f9f9f9; }
			.rafw-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
			.rafw-badge-pending { background: #fef3c7; color: #92400e; }
			.rafw-badge-notified { background: #d1fae5; color: #065f46; }
			.rafw-empty { color: #646970; font-style: italic; padding: 16px 0; }
			'
		);
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		global $wpdb;

		$table = $wpdb->prefix . RAFW_TABLE_NAME;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$subscribers = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i ORDER BY created_at DESC LIMIT 100',
				$table
			)
		);

		$pending_count  = 0;
		$notified_count = 0;

		foreach ( $subscribers as $row ) {
			if ( $row->notified_at ) {
				$notified_count++;
			} else {
				$pending_count++;
			}
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Restock Alerts', 'restock-alert-for-woocommerce' ); ?></h1>
			<p style="color:#646970;">
				<?php
				printf(
					/* translators: 1: pending count, 2: notified count */
					esc_html__( '%1$d pending &nbsp;·&nbsp; %2$d notified', 'restock-alert-for-woocommerce' ),
					(int) $pending_count,
					(int) $notified_count
				);
				?>
			</p>

			<?php if ( empty( $subscribers ) ) : ?>
				<p class="rafw-empty">
					<?php esc_html_e( 'No subscribers yet. They will appear here once customers sign up from out-of-stock product pages.', 'restock-alert-for-woocommerce' ); ?>
				</p>
			<?php else : ?>
				<table class="rafw-table widefat">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Product', 'restock-alert-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Email', 'restock-alert-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Subscribed', 'restock-alert-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Status', 'restock-alert-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Notified', 'restock-alert-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $subscribers as $row ) : ?>
							<?php
							$product = wc_get_product( $row->product_id );
							$product_name = $product ? $product->get_name() : sprintf( __( 'Product #%d (deleted)', 'restock-alert-for-woocommerce' ), $row->product_id );
							$product_url  = $product ? get_edit_post_link( $row->product_id ) : '';
							?>
							<tr>
								<td>
									<?php if ( $product_url ) : ?>
										<a href="<?php echo esc_url( $product_url ); ?>">
											<?php echo esc_html( $product_name ); ?>
										</a>
									<?php else : ?>
										<?php echo esc_html( $product_name ); ?>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( $row->email ); ?></td>
								<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $row->created_at ) ) ); ?></td>
								<td>
									<?php if ( $row->notified_at ) : ?>
										<span class="rafw-badge rafw-badge-notified">
											<?php esc_html_e( 'Notified', 'restock-alert-for-woocommerce' ); ?>
										</span>
									<?php else : ?>
										<span class="rafw-badge rafw-badge-pending">
											<?php esc_html_e( 'Pending', 'restock-alert-for-woocommerce' ); ?>
										</span>
									<?php endif; ?>
								</td>
								<td>
									<?php echo $row->notified_at ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $row->notified_at ) ) ) : '—'; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}