<?php
/**
 * Handles the plugin's admin page: subscriber list, settings, export.
 *
 * @package RestockAlertForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RAFW_Admin {

	const PAGE_SLUG  = 'restock-alert-for-woocommerce';
	const OPTION_KEY = 'rafw_settings';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_footer', array( $this, 'output_tab_script' ) );
		add_action( 'admin_post_rafw_export_csv', array( $this, 'handle_export_csv' ) );
	}

	public function add_admin_menu() {
		add_menu_page(
			__( 'Restock Alerts', 'restock-alert-for-woocommerce' ),
			__( 'Restock Alerts', 'restock-alert-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-bell',
			57
		);
	}

	public function register_settings() {
		register_setting(
			'rafw_settings_group',
			self::OPTION_KEY,
			array( 'sanitize_callback' => array( $this, 'sanitize_settings' ) )
		);
	}

	public function sanitize_settings( $input ) {
		return array(
			'button_text'   => isset( $input['button_text'] ) ? sanitize_text_field( wp_unslash( $input['button_text'] ) ) : __( 'Notify Me', 'restock-alert-for-woocommerce' ),
			'email_subject' => isset( $input['email_subject'] ) ? sanitize_text_field( wp_unslash( $input['email_subject'] ) ) : '',
			'email_body'    => isset( $input['email_body'] ) ? sanitize_textarea_field( wp_unslash( $input['email_body'] ) ) : '',
		);
	}

	public static function get_setting( $key, $default = '' ) {
		$settings = get_option( self::OPTION_KEY, array() );
		return isset( $settings[ $key ] ) ? $settings[ $key ] : $default;
	}

	public function handle_export_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'restock-alert-for-woocommerce' ) );
		}

		check_admin_referer( 'rafw_export_csv' );

		global $wpdb;
		$table = $wpdb->prefix . RAFW_TABLE_NAME;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY created_at DESC', $table ) );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="restock-alerts-' . gmdate( 'Y-m-d' ) . '.csv"' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array( 'ID', 'Product ID', 'Product Name', 'Email', 'Signed Up', 'Status', 'Notified At' ) );

		foreach ( $rows as $row ) {
			$product = wc_get_product( $row->product_id );
			fputcsv( $output, array(
				$row->id,
				$row->product_id,
				$product ? $product->get_name() : 'Deleted',
				$row->email,
				$row->created_at,
				$row->notified_at ? 'Notified' : 'Pending',
				$row->notified_at ? $row->notified_at : '',
			) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $output );
		exit;
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'alerts';

		global $wpdb;
		$table = $wpdb->prefix . RAFW_TABLE_NAME;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$subscribers    = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY created_at DESC LIMIT 100', $table ) );
		$pending_count  = 0;
		$notified_count = 0;

		foreach ( $subscribers as $row ) {
			$row->notified_at ? $notified_count++ : $pending_count++;
		}

		$this->output_styles();
		?>
		<div class="wrap rafw-wrap">
			<h1><?php esc_html_e( 'Restock Alerts', 'restock-alert-for-woocommerce' ); ?></h1>

			<nav class="rafw-tabs">
				<a href="#" data-tab="alerts" class="rafw-tab <?php echo 'alerts' === $active_tab ? 'is-active' : ''; ?>">
					<?php esc_html_e( 'Alerts', 'restock-alert-for-woocommerce' ); ?>
				</a>
				<a href="#" data-tab="settings" class="rafw-tab <?php echo 'settings' === $active_tab ? 'is-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'restock-alert-for-woocommerce' ); ?>
				</a>
			</nav>

			<div class="rafw-panel">

				<div class="rafw-tab-panel <?php echo 'alerts' !== $active_tab ? 'rafw-hidden' : ''; ?>" data-tab="alerts">
					<div class="rafw-stats">
						<div class="rafw-stat-card">
							<div class="rafw-stat-number"><?php echo (int) $pending_count; ?></div>
							<div class="rafw-stat-label"><?php esc_html_e( 'Pending', 'restock-alert-for-woocommerce' ); ?></div>
						</div>
						<div class="rafw-stat-card">
							<div class="rafw-stat-number"><?php echo (int) $notified_count; ?></div>
							<div class="rafw-stat-label"><?php esc_html_e( 'Notified', 'restock-alert-for-woocommerce' ); ?></div>
						</div>
					</div>

					<div class="rafw-toolbar">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="rafw_export_csv" />
							<?php wp_nonce_field( 'rafw_export_csv' ); ?>
							<button type="submit" class="rafw-btn-outline">
								↓ <?php esc_html_e( 'Export CSV', 'restock-alert-for-woocommerce' ); ?>
							</button>
						</form>
					</div>

					<?php if ( empty( $subscribers ) ) : ?>
						<p class="rafw-empty"><?php esc_html_e( 'No alerts yet.', 'restock-alert-for-woocommerce' ); ?></p>
					<?php else : ?>
						<table class="rafw-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Product', 'restock-alert-for-woocommerce' ); ?></th>
									<th><?php esc_html_e( 'Email', 'restock-alert-for-woocommerce' ); ?></th>
									<th><?php esc_html_e( 'Signed Up', 'restock-alert-for-woocommerce' ); ?></th>
									<th><?php esc_html_e( 'Status', 'restock-alert-for-woocommerce' ); ?></th>
									<th><?php esc_html_e( 'Notified', 'restock-alert-for-woocommerce' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $subscribers as $row ) : ?>
									<?php
									$product      = wc_get_product( $row->product_id );
									$product_name = $product ? $product->get_name() : sprintf(
										/* translators: %d: product ID number */
										__( 'Product #%d (deleted)', 'restock-alert-for-woocommerce' ),
										$row->product_id
									);
									$product_url  = $product ? get_edit_post_link( $row->product_id ) : '';
									?>
									<tr>
										<td>
											<?php if ( $product_url ) : ?>
												<a href="<?php echo esc_url( $product_url ); ?>"><?php echo esc_html( $product_name ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $product_name ); ?>
											<?php endif; ?>
										</td>
										<td><?php echo esc_html( $row->email ); ?></td>
										<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $row->created_at ) ) ); ?></td>
										<td>
											<?php if ( $row->notified_at ) : ?>
												<span class="rafw-badge rafw-badge-notified"><?php esc_html_e( 'Notified', 'restock-alert-for-woocommerce' ); ?></span>
											<?php else : ?>
												<span class="rafw-badge rafw-badge-pending"><?php esc_html_e( 'Pending', 'restock-alert-for-woocommerce' ); ?></span>
											<?php endif; ?>
										</td>
										<td><?php echo $row->notified_at ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $row->notified_at ) ) ) : '—'; ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>

				<div class="rafw-tab-panel <?php echo 'settings' !== $active_tab ? 'rafw-hidden' : ''; ?>" data-tab="settings">
					<form method="post" action="options.php">
						<?php settings_fields( 'rafw_settings_group' ); ?>

						<div class="rafw-settings-grid">
							<div class="rafw-settings-card">
								<h3><?php esc_html_e( 'Button', 'restock-alert-for-woocommerce' ); ?></h3>
								<label class="rafw-label"><?php esc_html_e( 'Button Text', 'restock-alert-for-woocommerce' ); ?></label>
								<input
									type="text"
									class="rafw-input"
									name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_text]"
									value="<?php echo esc_attr( self::get_setting( 'button_text', __( 'Notify Me', 'restock-alert-for-woocommerce' ) ) ); ?>"
									placeholder="Notify Me"
								/>
							</div>

							<div class="rafw-settings-card">
								<h3><?php esc_html_e( 'Restock Email', 'restock-alert-for-woocommerce' ); ?></h3>
								<label class="rafw-label"><?php esc_html_e( 'Subject', 'restock-alert-for-woocommerce' ); ?></label>
								<input
									type="text"
									class="rafw-input"
									name="<?php echo esc_attr( self::OPTION_KEY ); ?>[email_subject]"
									value="<?php echo esc_attr( self::get_setting( 'email_subject' ) ); ?>"
									placeholder="<?php esc_attr_e( '{product} is back in stock at {site}', 'restock-alert-for-woocommerce' ); ?>"
								/>
								<p class="rafw-hint"><?php esc_html_e( 'Available tags: {product}, {site}', 'restock-alert-for-woocommerce' ); ?></p>

								<label class="rafw-label" style="margin-top:14px;"><?php esc_html_e( 'Body', 'restock-alert-for-woocommerce' ); ?></label>
								<textarea
									class="rafw-input rafw-textarea"
									name="<?php echo esc_attr( self::OPTION_KEY ); ?>[email_body]"
									rows="5"
									placeholder="<?php esc_attr_e( 'Hi, {product} is back in stock. Shop now: {url}', 'restock-alert-for-woocommerce' ); ?>"
								><?php echo esc_textarea( self::get_setting( 'email_body' ) ); ?></textarea>
								<p class="rafw-hint"><?php esc_html_e( 'Available tags: {product}, {url}, {site}', 'restock-alert-for-woocommerce' ); ?></p>
							</div>
						</div>

						<div style="margin-top:20px;">
							<button type="submit" class="rafw-btn-save">
								<?php esc_html_e( 'Save Settings', 'restock-alert-for-woocommerce' ); ?>
							</button>
						</div>
					</form>
				</div>

			</div>
		</div>
		<?php
	}

	private function output_styles() {
		?>
		<style>
		.rafw-wrap { max-width: 960px; }
		.rafw-tabs { display: flex; gap: 4px; border-bottom: 2px solid #e5e7eb; margin-bottom: 0; margin-top: 12px; }
		.rafw-tab { display: inline-block; padding: 9px 16px; text-decoration: none; color: #6b7280; font-weight: 500; font-size: 13px; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.12s; }
		.rafw-tab:hover { color: #720eec; }
		.rafw-tab.is-active { color: #720eec; border-bottom-color: #720eec; font-weight: 600; }
		.rafw-panel { background: #fff; border: 1px solid #e5e7eb; border-top: none; border-radius: 0 0 10px 10px; padding: 24px; }
		.rafw-stats { display: flex; gap: 12px; margin-bottom: 20px; }
		.rafw-stat-card { background: #faf7ff; border: 1px solid #ede9fe; border-radius: 8px; padding: 12px 20px; display: flex; align-items: center; gap: 10px; }
		.rafw-stat-number { font-size: 22px; font-weight: 700; color: #720eec; line-height: 1; }
		.rafw-stat-label { font-size: 12px; color: #7c3aed; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
		.rafw-toolbar { display: flex; justify-content: flex-end; margin-bottom: 14px; }
		.rafw-btn-outline { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border: 1.5px solid #720eec; border-radius: 7px; background: #fff; color: #720eec; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.12s; }
		.rafw-btn-outline:hover { background: #720eec; color: #fff; }
		.rafw-table { border-collapse: collapse; width: 100%; }
		.rafw-table th { padding: 10px 14px; text-align: left; background: #f9fafb; font-size: 11px; font-weight: 700; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.06em; border-bottom: 1px solid #e5e7eb; }
		.rafw-table td { padding: 12px 14px; font-size: 13px; color: #374151; border-bottom: 1px solid #f3f4f6; }
		.rafw-table tr:last-child td { border-bottom: none; }
		.rafw-table tr:hover td { background: #faf7ff; }
		.rafw-table a { color: #720eec; text-decoration: none; font-weight: 600; }
		.rafw-table a:hover { text-decoration: underline; }
		.rafw-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
		.rafw-badge::before { content: ""; width: 6px; height: 6px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
		.rafw-badge-pending { background: #fef3c7; color: #92400e; }
		.rafw-badge-pending::before { background: #f59e0b; }
		.rafw-badge-notified { background: #ede9fe; color: #5b21b6; }
		.rafw-badge-notified::before { background: #720eec; }
		.rafw-empty { color: #9ca3af; font-style: italic; padding: 32px 0; text-align: center; }
		.rafw-settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
		.rafw-settings-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
		.rafw-settings-card h3 { margin: 0 0 18px; font-size: 13px; color: #111827; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; padding-bottom: 12px; border-bottom: 1px solid #f3f4f6; }
		.rafw-label { display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px; }
		.rafw-input { width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 7px; font-size: 13px; background: #fff; box-sizing: border-box; transition: border-color 0.12s, box-shadow 0.12s; color: #111827; }
		.rafw-input:focus { border-color: #720eec; outline: none; box-shadow: 0 0 0 3px rgba(114,14,236,0.10); }
		.rafw-textarea { resize: vertical; min-height: 100px; }
		.rafw-hint { font-size: 11px; color: #9ca3af; margin: 5px 0 0; font-style: italic; }
		.rafw-btn-save { padding: 9px 22px; background: #720eec; color: #fff; border: none; border-radius: 7px; font-size: 13px; font-weight: 600; cursor: pointer; transition: background 0.12s; }
		.rafw-btn-save:hover { background: #5c0bbf; }
		.rafw-hidden { display: none !important; }
		</style>
		<?php
	}

	public function output_tab_script() {
		$screen = get_current_screen();
		if ( ! $screen || 'toplevel_page_' . self::PAGE_SLUG !== $screen->id ) {
			return;
		}
		?>
		<script>
		document.addEventListener('DOMContentLoaded', function () {
			var tabs = document.querySelectorAll('.rafw-tab');
			var panels = document.querySelectorAll('.rafw-tab-panel');

			tabs.forEach(function (tab) {
				tab.addEventListener('click', function (e) {
					e.preventDefault();
					var target = tab.getAttribute('data-tab');

					tabs.forEach(function (t) { t.classList.remove('is-active'); });
					tab.classList.add('is-active');

					panels.forEach(function (p) {
						p.classList.toggle('rafw-hidden', p.getAttribute('data-tab') !== target);
					});

					if (history.replaceState) {
						var url = new URL(window.location.href);
						url.searchParams.set('tab', target);
						history.replaceState(null, '', url);
					}
				});
			});
		});
		</script>
		<?php
	}
}