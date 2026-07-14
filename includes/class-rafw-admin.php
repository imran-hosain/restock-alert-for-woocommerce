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
			'button_text'        => isset( $input['button_text'] ) ? sanitize_text_field( wp_unslash( $input['button_text'] ) ) : __( 'Notify Me', 'restock-alert-for-woocommerce' ),
			'btn_text_color'     => isset( $input['btn_text_color'] ) ? sanitize_hex_color( $input['btn_text_color'] ) : '#ffffff',
			'btn_text_hover'     => isset( $input['btn_text_hover'] ) ? sanitize_hex_color( $input['btn_text_hover'] ) : '#ffffff',
			'btn_font_size'      => isset( $input['btn_font_size'] ) ? absint( $input['btn_font_size'] ) : 14,
			'btn_font_weight'    => isset( $input['btn_font_weight'] ) ? sanitize_text_field( $input['btn_font_weight'] ) : '600',
			'btn_font_family'    => isset( $input['btn_font_family'] ) ? sanitize_text_field( wp_unslash( $input['btn_font_family'] ) ) : 'inherit',
			'btn_text_transform' => isset( $input['btn_text_transform'] ) ? sanitize_text_field( $input['btn_text_transform'] ) : 'none',
			'btn_bg_color'       => isset( $input['btn_bg_color'] ) ? sanitize_hex_color( $input['btn_bg_color'] ) : '#720eec',
			'btn_hover_bg'       => isset( $input['btn_hover_bg'] ) ? sanitize_hex_color( $input['btn_hover_bg'] ) : '#5c0bbf',
			'btn_border_width'   => isset( $input['btn_border_width'] ) ? absint( $input['btn_border_width'] ) : 0,
			'btn_border_color'   => isset( $input['btn_border_color'] ) ? sanitize_hex_color( $input['btn_border_color'] ) : '#720eec',
			'btn_radius'         => isset( $input['btn_radius'] ) ? absint( $input['btn_radius'] ) : 8,
			'btn_box_shadow'     => isset( $input['btn_box_shadow'] ) ? sanitize_text_field( wp_unslash( $input['btn_box_shadow'] ) ) : '0 2px 6px rgba(114, 14, 236, 0.25)',
			'btn_padding_v'      => isset( $input['btn_padding_v'] ) ? absint( $input['btn_padding_v'] ) : 10,
			'btn_padding_h'      => isset( $input['btn_padding_h'] ) ? absint( $input['btn_padding_h'] ) : 20,
			'btn_margin_v'       => isset( $input['btn_margin_v'] ) ? absint( $input['btn_margin_v'] ) : 0,
			'btn_margin_h'       => isset( $input['btn_margin_h'] ) ? absint( $input['btn_margin_h'] ) : 0,
			'email_subject'      => isset( $input['email_subject'] ) ? sanitize_text_field( wp_unslash( $input['email_subject'] ) ) : '',
			'email_body'         => isset( $input['email_body'] ) ? sanitize_textarea_field( wp_unslash( $input['email_body'] ) ) : '',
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
					<div class="rafw-header-actions">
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
									<?php esc_html_e( 'Export CSV', 'restock-alert-for-woocommerce' ); ?> ↓
								</button>
							</form>
						</div>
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
								<h3><?php esc_html_e( 'Notify Me Button', 'restock-alert-for-woocommerce' ); ?></h3>

								<label class="rafw-label"><?php esc_html_e( 'Button Text', 'restock-alert-for-woocommerce' ); ?></label>
								<input
									type="text"
									class="rafw-input"
									id="rafw-btn-text"
									name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_text]"
									value="<?php echo esc_attr( self::get_setting( 'button_text', __( 'Notify Me', 'restock-alert-for-woocommerce' ) ) ); ?>"
									placeholder="Notify Me"
								/>

								<div class="rafw-subheading">
									<?php esc_html_e( 'Button Style', 'restock-alert-for-woocommerce' ); ?>
								</div>
								<div class="rafw-style-grid">
									<!-- Row 1: Text Color, Text Hover -->
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Text Color', 'restock-alert-for-woocommerce' ); ?></label>
										<div class="rafw-color-wrap">
											<input type="color" class="rafw-color-picker" id="rafw-btn-text-color" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_text_color]" value="<?php echo esc_attr( self::get_setting( 'btn_text_color', '#ffffff' ) ); ?>" />
											<span class="rafw-color-hex" data-for="rafw-btn-text-color"><?php echo esc_html( self::get_setting( 'btn_text_color', '#ffffff' ) ); ?></span>
										</div>
									</div>
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Text Hover Color', 'restock-alert-for-woocommerce' ); ?></label>
										<div class="rafw-color-wrap">
											<input type="color" class="rafw-color-picker" id="rafw-btn-text-hover" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_text_hover]" value="<?php echo esc_attr( self::get_setting( 'btn_text_hover', '#ffffff' ) ); ?>" />
											<span class="rafw-color-hex" data-for="rafw-btn-text-hover"><?php echo esc_html( self::get_setting( 'btn_text_hover', '#ffffff' ) ); ?></span>
										</div>
									</div>

									<!-- Row 2: Font Size, Font Weight -->
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Font Size (px)', 'restock-alert-for-woocommerce' ); ?></label>
										<input type="number" class="rafw-input rafw-input-sm" id="rafw-btn-font-size" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_font_size]" value="<?php echo esc_attr( self::get_setting( 'btn_font_size', '14' ) ); ?>" min="10" max="30" />
									</div>
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Font Weight', 'restock-alert-for-woocommerce' ); ?></label>
										<select class="rafw-input rafw-input-sm" id="rafw-btn-font-weight" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_font_weight]">
											<?php $fw = self::get_setting( 'btn_font_weight', '600' ); ?>
											<option value="normal" <?php selected( $fw, 'normal' ); ?>>Normal</option>
											<option value="500" <?php selected( $fw, '500' ); ?>>Medium (500)</option>
											<option value="600" <?php selected( $fw, '600' ); ?>>Semi Bold (600)</option>
											<option value="700" <?php selected( $fw, '700' ); ?>>Bold (700)</option>
										</select>
									</div>

									<!-- Row 3: Font Family, Text Transform -->
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Font Family', 'restock-alert-for-woocommerce' ); ?></label>
										<input type="text" class="rafw-input rafw-input-sm" id="rafw-btn-font-family" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_font_family]" value="<?php echo esc_attr( self::get_setting( 'btn_font_family', 'inherit' ) ); ?>" placeholder="e.g. Arial, sans-serif" />
									</div>
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Text Transform', 'restock-alert-for-woocommerce' ); ?></label>
										<select class="rafw-input rafw-input-sm" id="rafw-btn-text-transform" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_text_transform]">
											<?php $tt = self::get_setting( 'btn_text_transform', 'none' ); ?>
											<option value="none" <?php selected( $tt, 'none' ); ?>>None</option>
											<option value="uppercase" <?php selected( $tt, 'uppercase' ); ?>>Uppercase</option>
											<option value="lowercase" <?php selected( $tt, 'lowercase' ); ?>>Lowercase</option>
											<option value="capitalize" <?php selected( $tt, 'capitalize' ); ?>>Capitalize</option>
										</select>
									</div>

									<!-- Row 4: Background Color, Hover Background -->
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Background Color', 'restock-alert-for-woocommerce' ); ?></label>
										<div class="rafw-color-wrap">
											<input type="color" class="rafw-color-picker" id="rafw-btn-bg" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_bg_color]" value="<?php echo esc_attr( self::get_setting( 'btn_bg_color', '#720eec' ) ); ?>" />
											<span class="rafw-color-hex" data-for="rafw-btn-bg"><?php echo esc_html( self::get_setting( 'btn_bg_color', '#720eec' ) ); ?></span>
										</div>
									</div>
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Hover Background', 'restock-alert-for-woocommerce' ); ?></label>
										<div class="rafw-color-wrap">
											<input type="color" class="rafw-color-picker" id="rafw-btn-hover-bg" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_hover_bg]" value="<?php echo esc_attr( self::get_setting( 'btn_hover_bg', '#5c0bbf' ) ); ?>" />
											<span class="rafw-color-hex" data-for="rafw-btn-hover-bg"><?php echo esc_html( self::get_setting( 'btn_hover_bg', '#5c0bbf' ) ); ?></span>
										</div>
									</div>

									<!-- Row 5: Border Width, Border Color -->
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Border Width (px)', 'restock-alert-for-woocommerce' ); ?></label>
										<input type="number" class="rafw-input rafw-input-sm" id="rafw-btn-border-width" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_border_width]" value="<?php echo esc_attr( self::get_setting( 'btn_border_width', '0' ) ); ?>" min="0" max="10" />
									</div>
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Border Color', 'restock-alert-for-woocommerce' ); ?></label>
										<div class="rafw-color-wrap">
											<input type="color" class="rafw-color-picker" id="rafw-btn-border-color" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_border_color]" value="<?php echo esc_attr( self::get_setting( 'btn_border_color', '#720eec' ) ); ?>" />
											<span class="rafw-color-hex" data-for="rafw-btn-border-color"><?php echo esc_html( self::get_setting( 'btn_border_color', '#720eec' ) ); ?></span>
										</div>
									</div>

									<!-- Row 6: Border Radius, Box Shadow -->
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Border Radius (px)', 'restock-alert-for-woocommerce' ); ?></label>
										<input type="number" class="rafw-input rafw-input-sm" id="rafw-btn-radius" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_radius]" value="<?php echo esc_attr( self::get_setting( 'btn_radius', '8' ) ); ?>" min="0" max="100" />
									</div>
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Box Shadow', 'restock-alert-for-woocommerce' ); ?></label>
										<input type="text" class="rafw-input rafw-input-sm" id="rafw-btn-box-shadow" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_box_shadow]" value="<?php echo esc_attr( self::get_setting( 'btn_box_shadow', '0 2px 6px rgba(114, 14, 236, 0.25)' ) ); ?>" placeholder="e.g. 0 2px 4px rgba(0,0,0,0.1)" />
									</div>

									<!-- Row 7: Padding, Margin -->
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Padding (V × H px)', 'restock-alert-for-woocommerce' ); ?></label>
										<div style="display:flex;gap:6px;">
											<input type="number" class="rafw-input rafw-input-sm" id="rafw-btn-pad-v" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_padding_v]" value="<?php echo esc_attr( self::get_setting( 'btn_padding_v', '10' ) ); ?>" min="0" max="40" placeholder="V" />
											<input type="number" class="rafw-input rafw-input-sm" id="rafw-btn-pad-h" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_padding_h]" value="<?php echo esc_attr( self::get_setting( 'btn_padding_h', '20' ) ); ?>" min="0" max="60" placeholder="H" />
										</div>
									</div>
									<div class="rafw-style-field">
										<label class="rafw-label"><?php esc_html_e( 'Margin (V × H px)', 'restock-alert-for-woocommerce' ); ?></label>
										<div style="display:flex;gap:6px;">
											<input type="number" class="rafw-input rafw-input-sm" id="rafw-btn-margin-v" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_margin_v]" value="<?php echo esc_attr( self::get_setting( 'btn_margin_v', '0' ) ); ?>" min="0" max="40" placeholder="V" />
											<input type="number" class="rafw-input rafw-input-sm" id="rafw-btn-margin-h" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[btn_margin_h]" value="<?php echo esc_attr( self::get_setting( 'btn_margin_h', '0' ) ); ?>" min="0" max="60" placeholder="H" />
										</div>
									</div>
								</div>

								<div class="rafw-preview-section">
									<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
										<label class="rafw-label" style="margin-bottom:0;"><?php esc_html_e( 'Live Preview', 'restock-alert-for-woocommerce' ); ?></label>
										<button type="button" id="rafw-btn-reset" class="rafw-btn-reset">
											↺ <?php esc_html_e( 'Reset to Default', 'restock-alert-for-woocommerce' ); ?>
										</button>
									</div>
									<div class="rafw-preview-area">
										<button type="button" id="rafw-btn-preview">
											<?php echo esc_html( self::get_setting( 'button_text', __( 'Notify Me', 'restock-alert-for-woocommerce' ) ) ); ?>
										</button>
									</div>
								</div>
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
		.rafw-tab { display: inline-block; padding: 9px 16px; text-decoration: none; color: #6b7280; font-weight: 500; font-size: 13px; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all ease-in 0.3s; }
		.rafw-tab:hover { color: #720eec; }
		.rafw-tab:focus { outline: none; box-shadow: none; }
		.rafw-tab.is-active { color: #720eec; border-bottom-color: #720eec; font-weight: 600; }
		.rafw-panel { background: #fff; border: 1px solid #e5e7eb; border-top: none; border-radius: 0 0 10px 10px; padding: 24px; }
		.rafw-header-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
		.rafw-stats { display: flex; gap: 12px; }
		.rafw-stat-card { background: #faf7ff; border: 1px solid #ede9fe; border-radius: 8px; padding: 12px 20px; display: flex; align-items: center; gap: 10px; }
		.rafw-stat-number { font-size: 22px; font-weight: 700; color: #720eec; line-height: 1; }
		.rafw-stat-label { font-size: 12px; color: #7c3aed; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
		.rafw-toolbar { display: flex; justify-content: flex-end; }
		.rafw-btn-outline { display: inline-flex; align-items: center; gap: 6px; padding: 12px 15px; border: 1.5px solid #720eec; border-radius: 7px; background: #fff; color: #720eec; font-size: 13px; font-weight: 600; cursor: pointer; transition: all ease-in 0.3s; }
		.rafw-btn-outline:hover { background: #720eec; color: #fff; transition: all ease-in 0.3s; }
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
		.rafw-settings-card h3 { margin: 0 0 18px; font-size: 13px; color: #111827; font-weight: 700; letter-spacing: 0.05em; padding-bottom: 12px; border-bottom: 1px solid #f3f4f6; }
		.rafw-label { display: block; font-size: 12px; font-weight: 600; color: #374151; margin-bottom: 6px; }
		.rafw-subheading { display: block; font-size: 12px; font-weight: 600; color: #374151; margin: 24px 0 12px; border-bottom: 1px solid #f3f4f6; padding-bottom: 8px; }
		.rafw-input, input.rafw-input[type="text"], textarea.rafw-input { width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 7px; font-size: 13px; background: #fff; box-sizing: border-box; transition: border-color 0.12s, box-shadow 0.12s; color: #111827; }
		.rafw-input:focus, input.rafw-input[type="text"]:focus, textarea.rafw-input:focus { border-color: #720eec; outline: none; box-shadow: 0 0 0 3px rgba(114,14,236,0.10); }
		.rafw-textarea { resize: vertical; min-height: 100px; }
		.rafw-hint { font-size: 11px; color: #9ca3af; margin: 5px 0 0; font-style: italic; }
		.rafw-btn-save { padding: 12px 15px; background: #720eec; color: #fff; border: none; border-radius: 7px; font-size: 13px; font-weight: 600; cursor: pointer; transition: background 0.12s; }
		.rafw-btn-save:hover { background: #5c0bbf; }
		.rafw-hidden { display: none !important; }
		.rafw-style-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 16px; }
		.rafw-style-field { }
		.rafw-color-wrap { display: flex; align-items: center; gap: 8px; }
		.rafw-color-picker { -webkit-appearance: none; -moz-appearance: none; appearance: none; width: 36px; height: 36px; border: 2px solid #e5e7eb; border-radius: 8px; padding: 2px; cursor: pointer; background: none; }
		.rafw-color-picker::-webkit-color-swatch-wrapper { padding: 0; }
		.rafw-color-picker::-webkit-color-swatch { border: none; border-radius: 5px; }
		.rafw-color-picker::-moz-color-swatch { border: none; border-radius: 5px; }
		.rafw-color-hex { font-size: 12px; color: #6b7280; font-family: monospace; background: #f9fafb; padding: 4px 8px; border-radius: 5px; border: 1px solid #e5e7eb; }
		.rafw-input-sm { max-width: 100%; }
		input.rafw-input-sm[type="number"] { width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 7px; font-size: 13px; background: #fff; box-sizing: border-box; transition: border-color 0.12s, box-shadow 0.12s; color: #111827; }
		input.rafw-input-sm[type="number"]:focus { border-color: #720eec; outline: none; box-shadow: 0 0 0 3px rgba(114,14,236,0.10); }
		.rafw-preview-section { margin-top: 18px; }
		.rafw-preview-area { background: #f9fafb; border: 1px dashed #d1d5db; border-radius: 8px; padding: 24px; display: flex; align-items: center; justify-content: center; }
		#rafw-btn-preview { font-weight: 600; cursor: default; transition: all 0.15s ease; line-height: 1.2; }
		.rafw-btn-reset { background: none; border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 10px; font-size: 11px; font-weight: 600; color: #6b7280; cursor: pointer; transition: all ease-in 0.3s; }
		.rafw-btn-reset:hover { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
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

						/* Update _wp_http_referer so form saves redirect back to the correct tab */
						document.querySelectorAll('input[name="_wp_http_referer"]').forEach(function (input) {
							var refererUrl = new URL(input.value, window.location.origin);
							refererUrl.searchParams.set('tab', target);
							input.value = refererUrl.pathname + refererUrl.search;
						});
					}
				});
			});

			/* --- Live Preview for Button Styles --- */
			var preview = document.getElementById('rafw-btn-preview');
			if (!preview) return;

			var fields = {
				bg:        document.getElementById('rafw-btn-bg'),
				color:     document.getElementById('rafw-btn-text-color'),
				hoverBg:   document.getElementById('rafw-btn-hover-bg'),
				hoverCol:  document.getElementById('rafw-btn-text-hover'),
				borderC:   document.getElementById('rafw-btn-border-color'),
				borderW:   document.getElementById('rafw-btn-border-width'),
				radius:    document.getElementById('rafw-btn-radius'),
				fontSize:  document.getElementById('rafw-btn-font-size'),
				fontWeight:document.getElementById('rafw-btn-font-weight'),
				fontFam:   document.getElementById('rafw-btn-font-family'),
				textTrans: document.getElementById('rafw-btn-text-transform'),
				boxShadow: document.getElementById('rafw-btn-box-shadow'),
				padV:      document.getElementById('rafw-btn-pad-v'),
				padH:      document.getElementById('rafw-btn-pad-h'),
				marginV:   document.getElementById('rafw-btn-margin-v'),
				marginH:   document.getElementById('rafw-btn-margin-h'),
				text:      document.getElementById('rafw-btn-text')
			};

			var hoverBgValue = fields.hoverBg ? fields.hoverBg.value : '';
			var hoverColValue = fields.hoverCol ? fields.hoverCol.value : '';

			function updatePreview() {
				var s = preview.style;
				if (fields.bg) s.background = fields.bg.value;
				if (fields.color) s.color = fields.color.value;
				if (fields.borderC && fields.borderW) s.border = fields.borderW.value + 'px solid ' + fields.borderC.value;
				if (fields.radius) s.borderRadius = fields.radius.value + 'px';
				if (fields.fontSize) s.fontSize = fields.fontSize.value + 'px';
				if (fields.fontWeight) s.fontWeight = fields.fontWeight.value;
				if (fields.fontFam && fields.fontFam.value) s.fontFamily = fields.fontFam.value;
				if (fields.textTrans) s.textTransform = fields.textTrans.value;
				if (fields.boxShadow) s.boxShadow = fields.boxShadow.value;
				if (fields.padV && fields.padH) s.padding = fields.padV.value + 'px ' + fields.padH.value + 'px';
				if (fields.marginV && fields.marginH) s.margin = fields.marginV.value + 'px ' + fields.marginH.value + 'px';
				if (fields.text) preview.textContent = fields.text.value || 'Notify Me';
				
				if (fields.hoverBg) hoverBgValue = fields.hoverBg.value;
				if (fields.hoverCol) hoverColValue = fields.hoverCol.value;
			}

			/* Update hex labels when color changes */
			document.querySelectorAll('.rafw-color-picker').forEach(function (picker) {
				picker.addEventListener('input', function () {
					var hex = document.querySelector('.rafw-color-hex[data-for="' + picker.id + '"]');
					if (hex) hex.textContent = picker.value;
					updatePreview();
				});
			});

			/* Update preview on number/text/select inputs */
			['rafw-btn-border-width','rafw-btn-radius','rafw-btn-font-size','rafw-btn-font-weight','rafw-btn-font-family','rafw-btn-text-transform','rafw-btn-box-shadow','rafw-btn-pad-v','rafw-btn-pad-h','rafw-btn-margin-v','rafw-btn-margin-h','rafw-btn-text'].forEach(function (id) {
				var el = document.getElementById(id);
				if (el) el.addEventListener('input', updatePreview);
				if (el && el.tagName === 'SELECT') el.addEventListener('change', updatePreview);
			});

			/* Hover effect */
			preview.addEventListener('mouseenter', function () {
				preview.style.background = hoverBgValue;
				preview.style.color = hoverColValue;
			});
			preview.addEventListener('mouseleave', function () {
				preview.style.background = fields.bg ? fields.bg.value : '';
				preview.style.color = fields.color ? fields.color.value : '';
			});

			updatePreview();

			/* --- Reset to Default --- */
			var defaults = {
				'rafw-btn-text-color': '#ffffff',
				'rafw-btn-text-hover': '#ffffff',
				'rafw-btn-font-size': '14',
				'rafw-btn-font-weight': '600',
				'rafw-btn-font-family': 'inherit',
				'rafw-btn-text-transform': 'none',
				'rafw-btn-bg': '#720eec',
				'rafw-btn-hover-bg': '#5c0bbf',
				'rafw-btn-border-width': '0',
				'rafw-btn-border-color': '#720eec',
				'rafw-btn-radius': '8',
				'rafw-btn-box-shadow': '0 2px 6px rgba(114, 14, 236, 0.25)',
				'rafw-btn-pad-v': '10',
				'rafw-btn-pad-h': '20',
				'rafw-btn-margin-v': '0',
				'rafw-btn-margin-h': '0',
				'rafw-btn-text': 'Notify Me'
			};

			var resetBtn = document.getElementById('rafw-btn-reset');
			if (resetBtn) {
				resetBtn.addEventListener('click', function () {
					Object.keys(defaults).forEach(function (id) {
						var el = document.getElementById(id);
						if (el) {
							el.value = defaults[id];
							/* Update hex label for color pickers */
							var hex = document.querySelector('.rafw-color-hex[data-for="' + id + '"]');
							if (hex) hex.textContent = defaults[id];
						}
					});
					updatePreview();
				});
			}
		});
		</script>
		<?php
	}
}