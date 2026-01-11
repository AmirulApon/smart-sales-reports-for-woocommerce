<?php
/**
 * Menu Class
 *
 * Handles admin menu integration and page rendering.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooSmart Reports Menu Class
 *
 * @since 1.0.0
 */
class Smart_Sales_Reports_Menu {

	/**
	 * Instance of this class.
	 *
	 * @var Smart_Sales_Reports_Menu
	 */
	private static $instance = null;

	/**
	 * Settings instance.
	 *
	 * @var Smart_Sales_Reports_Settings
	 */
	private $settings;

	/**
	 * Get singleton instance.
	 *
	 * @return Smart_Sales_Reports_Menu
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->settings = Smart_Sales_Reports_Settings::instance();
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ), 20 );
	}

	/**
	 * Add menu page under WooCommerce.
	 *
	 * @since 1.0.0
	 */
	public function add_menu_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Smart Sales Reports', 'smart-sales-reports-for-woocommerce' ),
			__( 'Smart Sales Reports', 'smart-sales-reports-for-woocommerce' ),
			'manage_woocommerce',
			'smart-sales-reports-for-woocommerce',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Render main reports page.
	 *
	 * @since 1.0.0
	 */
	public function render_page() {
		// Check user capability.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'smart-sales-reports-for-woocommerce' ) );
		}

		// Check if WooCommerce is active.
		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_die( esc_html__( 'WooCommerce is required for this plugin to work. Please install and activate WooCommerce.', 'smart-sales-reports-for-woocommerce' ) );
		}

		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'sales';

		// Handle settings updated notice.
		if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully.', 'smart-sales-reports-for-woocommerce' ) . '</p></div>';
		}

		?>
		<div class="wrap smart-sales-reports-wrap">
			<h1><?php esc_html_e( 'Smart Sales Reports', 'smart-sales-reports-for-woocommerce' ); ?></h1>

			<nav class="nav-tab-wrapper">
				<?php
				$tabs = array(
					'sales'    => __( 'Sales', 'smart-sales-reports-for-woocommerce' ),
					'orders'   => __( 'Orders', 'smart-sales-reports-for-woocommerce' ),
					'products' => __( 'Products', 'smart-sales-reports-for-woocommerce' ),
					'customers' => __( 'Customers', 'smart-sales-reports-for-woocommerce' ),
					'settings' => __( 'Settings', 'smart-sales-reports-for-woocommerce' ),
				);

				// Hide disabled report tabs.
				if ( ! $this->settings->is_feature_enabled( 'enable_sales_reports' ) ) {
					unset( $tabs['sales'] );
				}
				if ( ! $this->settings->is_feature_enabled( 'enable_order_reports' ) ) {
					unset( $tabs['orders'] );
				}
				if ( ! $this->settings->is_feature_enabled( 'enable_product_reports' ) ) {
					unset( $tabs['products'] );
				}
				if ( ! $this->settings->is_feature_enabled( 'enable_customer_reports' ) ) {
					unset( $tabs['customers'] );
				}

				// Ensure current tab is valid, default to first available tab or settings.
				if ( ! isset( $tabs[ $current_tab ] ) || ( 'settings' !== $current_tab && ! $this->is_valid_report_tab( $current_tab ) ) ) {
					$available_tabs = array_keys( $tabs );
					$current_tab    = ! empty( $available_tabs ) ? $available_tabs[0] : 'settings';
				}

				foreach ( $tabs as $tab_key => $tab_label ) {
					$active = $current_tab === $tab_key ? ' nav-tab-active' : '';
					echo '<a href="' . esc_url( add_query_arg( 'tab', $tab_key, admin_url( 'admin.php?page=smart-sales-reports-for-woocommerce' ) ) ) . '" class="nav-tab' . esc_attr( $active ) . '" data-tab="' . esc_attr( $tab_key ) . '">' . esc_html( $tab_label ) . '</a>';
				}
				?>
			</nav>

			<div class="smart-sales-reports-content">
				<?php
				switch ( $current_tab ) {
					case 'sales':
						if ( $this->settings->is_feature_enabled( 'enable_sales_reports' ) ) {
							$this->render_sales_tab();
						}
						break;
					case 'orders':
						if ( $this->settings->is_feature_enabled( 'enable_order_reports' ) ) {
							$this->render_orders_tab();
						}
						break;
					case 'products':
						if ( $this->settings->is_feature_enabled( 'enable_product_reports' ) ) {
							$this->render_products_tab();
						}
						break;
					case 'customers':
						if ( $this->settings->is_feature_enabled( 'enable_customer_reports' ) ) {
							$this->render_customers_tab();
						}
						break;
					case 'settings':
						$this->render_settings_tab();
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render sales tab.
	 *
	 * @since 1.0.0
	 */
	private function render_sales_tab() {
		$this->render_filters();
		$this->render_metrics_summary( 'sales' );
		if ( $this->settings->is_feature_enabled( 'enable_charts' ) ) {
			$this->render_chart_container();
		}
		$this->render_data_table( 'sales' );
	}

	/**
	 * Render orders tab.
	 *
	 * @since 1.0.0
	 */
	private function render_orders_tab() {
		$this->render_filters();
		$this->render_metrics_summary( 'orders' );
		if ( $this->settings->is_feature_enabled( 'enable_charts' ) ) {
			$this->render_chart_container();
		}
		$this->render_data_table( 'orders' );
	}

	/**
	 * Render products tab.
	 *
	 * @since 1.0.0
	 */
	private function render_products_tab() {
		$this->render_filters();
		$this->render_metrics_summary( 'products' );
		if ( $this->settings->is_feature_enabled( 'enable_charts' ) ) {
			$this->render_chart_container();
		}
		$this->render_data_table( 'products' );
	}

	/**
	 * Render customers tab.
	 *
	 * @since 1.0.0
	 */
	private function render_customers_tab() {
		$this->render_filters();
		$this->render_metrics_summary( 'customers' );
		if ( $this->settings->is_feature_enabled( 'enable_charts' ) ) {
			$this->render_chart_container();
		}
		$this->render_data_table( 'customers' );
	}

	/**
	 * Render filters panel.
	 *
	 * @since 1.0.0
	 */
	private function render_filters() {
		$default_date_range = $this->settings->get_setting( 'date_range_default', 'last_30_days' );
		$chart_type_default = $this->settings->get_setting( 'chart_type_default', 'line' );

		// Calculate default dates.
		$default_dates = $this->get_default_dates( $default_date_range );

		?>
		<div class="smart-sales-reports-filters">
			<form id="smart-sales-reports-filter-form" method="get">
				<input type="hidden" name="page" value="smart-sales-reports-for-woocommerce" />
				<input type="hidden" name="tab" value="<?php echo esc_attr( isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'sales' ); ?>" />

				<div class="filter-row">
					<div class="filter-group">
						<label for="date-range-preset"><?php esc_html_e( 'Date Range:', 'smart-sales-reports-for-woocommerce' ); ?></label>
						<select id="date-range-preset" name="date_range" class="date-range-preset">
							<option value="today" <?php selected( $default_date_range, 'today' ); ?>><?php esc_html_e( 'Today', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="yesterday" <?php selected( $default_date_range, 'yesterday' ); ?>><?php esc_html_e( 'Yesterday', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="last_7_days" <?php selected( $default_date_range, 'last_7_days' ); ?>><?php esc_html_e( 'Last 7 Days', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="last_30_days" <?php selected( $default_date_range, 'last_30_days' ); ?>><?php esc_html_e( 'Last 30 Days', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="this_month" <?php selected( $default_date_range, 'this_month' ); ?>><?php esc_html_e( 'This Month', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="last_month" <?php selected( $default_date_range, 'last_month' ); ?>><?php esc_html_e( 'Last Month', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="this_year" <?php selected( $default_date_range, 'this_year' ); ?>><?php esc_html_e( 'This Year', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="custom" <?php selected( $default_date_range, 'custom' ); ?>><?php esc_html_e( 'Custom Range', 'smart-sales-reports-for-woocommerce' ); ?></option>
						</select>
					</div>

					<div class="filter-group custom-date-range" style="display: none;">
						<label for="start-date"><?php esc_html_e( 'Start Date:', 'smart-sales-reports-for-woocommerce' ); ?></label>
						<input type="date" id="start-date" name="start_date" value="<?php echo esc_attr( $default_dates['start'] ); ?>" />

						<label for="end-date"><?php esc_html_e( 'End Date:', 'smart-sales-reports-for-woocommerce' ); ?></label>
						<input type="date" id="end-date" name="end_date" value="<?php echo esc_attr( $default_dates['end'] ); ?>" />
					</div>

					<div class="filter-group">
						<label for="order-status"><?php esc_html_e( 'Order Status:', 'smart-sales-reports-for-woocommerce' ); ?></label>
						<select id="order-status" name="status">
							<option value="all"><?php esc_html_e( 'All Statuses', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<?php
							$statuses = wc_get_order_statuses();
							foreach ( $statuses as $status_key => $status_label ) {
								echo '<option value="' . esc_attr( $status_key ) . '">' . esc_html( $status_label ) . '</option>';
							}
							?>
						</select>
					</div>

					<?php if ( $this->settings->is_feature_enabled( 'enable_charts' ) ) : ?>
					<div class="filter-group">
						<label for="chart-type"><?php esc_html_e( 'Chart Type:', 'smart-sales-reports-for-woocommerce' ); ?></label>
						<select id="chart-type" name="chart_type">
							<option value="line" <?php selected( $chart_type_default, 'line' ); ?>><?php esc_html_e( 'Line Chart', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="bar" <?php selected( $chart_type_default, 'bar' ); ?>><?php esc_html_e( 'Bar Chart', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="pie" <?php selected( $chart_type_default, 'pie' ); ?>><?php esc_html_e( 'Pie Chart', 'smart-sales-reports-for-woocommerce' ); ?></option>
							<option value="area" <?php selected( $chart_type_default, 'area' ); ?>><?php esc_html_e( 'Area Chart', 'smart-sales-reports-for-woocommerce' ); ?></option>
						</select>
					</div>
					<?php endif; ?>

					<div class="filter-group">
						<button type="button" id="smart-sales-reports-apply-filters" class="button button-primary">
							<?php esc_html_e( 'Apply Filters', 'smart-sales-reports-for-woocommerce' ); ?>
						</button>

						<?php if ( $this->settings->is_feature_enabled( 'enable_export' ) ) : ?>
						<button type="button" id="smart-sales-reports-export-csv" class="button">
							<?php esc_html_e( 'Export CSV', 'smart-sales-reports-for-woocommerce' ); ?>
						</button>
						<?php endif; ?>
					</div>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Render metrics summary cards.
	 *
	 * @since 1.0.0
	 * @param string $report_type Report type.
	 */
	private function render_metrics_summary( $report_type ) {
		?>
		<div id="smart-sales-reports-metrics" class="smart-sales-reports-metrics">
			<!-- Metrics will be loaded via AJAX -->
			<p class="loading-message"><?php esc_html_e( 'Loading metrics...', 'smart-sales-reports-for-woocommerce' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render chart container.
	 *
	 * @since 1.0.0
	 */
	private function render_chart_container() {
		?>
		<div id="smart-sales-reports-chart-container" class="smart-sales-reports-chart-container">
			<canvas id="smart-sales-reports-chart"></canvas>
		</div>
		<?php
	}

	/**
	 * Render data table container.
	 *
	 * @since 1.0.0
	 * @param string $report_type Report type.
	 */
	private function render_data_table( $report_type ) {
		?>
		<div id="smart-sales-reports-table-container" class="smart-sales-reports-table-container">
			<!-- Table will be loaded via AJAX -->
			<p class="loading-message"><?php esc_html_e( 'Loading data...', 'smart-sales-reports-for-woocommerce' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render settings tab.
	 *
	 * @since 1.0.0
	 */
	private function render_settings_tab() {
		$settings = $this->settings->get_all_settings();

		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'smart_sales_reports_save_settings', 'smart_sales_reports_settings_nonce' ); ?>
			<input type="hidden" name="action" value="smart_sales_reports_save_settings" />

			<table class="form-table">
				<tbody>
					<tr>
						<th scope="row">
							<label for="enable_sales_reports"><?php esc_html_e( 'Sales Reports', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" name="smart_sales_reports_settings[enable_sales_reports]" value="yes" <?php checked( $settings['enable_sales_reports'], 'yes' ); ?> />
								<?php esc_html_e( 'Enable sales reports', 'smart-sales-reports-for-woocommerce' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Show or hide the Sales Reports tab.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="enable_order_reports"><?php esc_html_e( 'Order Reports', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" name="smart_sales_reports_settings[enable_order_reports]" value="yes" <?php checked( $settings['enable_order_reports'], 'yes' ); ?> />
								<?php esc_html_e( 'Enable order reports', 'smart-sales-reports-for-woocommerce' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Show or hide the Order Reports tab.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="enable_product_reports"><?php esc_html_e( 'Product Reports', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" name="smart_sales_reports_settings[enable_product_reports]" value="yes" <?php checked( $settings['enable_product_reports'], 'yes' ); ?> />
								<?php esc_html_e( 'Enable product reports', 'smart-sales-reports-for-woocommerce' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Show or hide the Product Reports tab.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="enable_customer_reports"><?php esc_html_e( 'Customer Reports', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" name="smart_sales_reports_settings[enable_customer_reports]" value="yes" <?php checked( $settings['enable_customer_reports'], 'yes' ); ?> />
								<?php esc_html_e( 'Enable customer reports', 'smart-sales-reports-for-woocommerce' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Show or hide the Customer Reports tab.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="enable_charts"><?php esc_html_e( 'Charts', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" name="smart_sales_reports_settings[enable_charts]" value="yes" <?php checked( $settings['enable_charts'], 'yes' ); ?> />
								<?php esc_html_e( 'Enable visual charts', 'smart-sales-reports-for-woocommerce' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Show or hide chart visualizations. Disable to improve performance if not needed.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="enable_export"><?php esc_html_e( 'Export', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" name="smart_sales_reports_settings[enable_export]" value="yes" <?php checked( $settings['enable_export'], 'yes' ); ?> />
								<?php esc_html_e( 'Enable CSV export', 'smart-sales-reports-for-woocommerce' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Show or hide the CSV export button.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="chart_type_default"><?php esc_html_e( 'Default Chart Type', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select name="smart_sales_reports_settings[chart_type_default]" id="chart_type_default">
								<option value="line" <?php selected( $settings['chart_type_default'], 'line' ); ?>><?php esc_html_e( 'Line Chart', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="bar" <?php selected( $settings['chart_type_default'], 'bar' ); ?>><?php esc_html_e( 'Bar Chart', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="pie" <?php selected( $settings['chart_type_default'], 'pie' ); ?>><?php esc_html_e( 'Pie Chart', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="area" <?php selected( $settings['chart_type_default'], 'area' ); ?>><?php esc_html_e( 'Area Chart', 'smart-sales-reports-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Default chart type when reports load.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="date_range_default"><?php esc_html_e( 'Default Date Range', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<select name="smart_sales_reports_settings[date_range_default]" id="date_range_default">
								<option value="today" <?php selected( $settings['date_range_default'], 'today' ); ?>><?php esc_html_e( 'Today', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="yesterday" <?php selected( $settings['date_range_default'], 'yesterday' ); ?>><?php esc_html_e( 'Yesterday', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="last_7_days" <?php selected( $settings['date_range_default'], 'last_7_days' ); ?>><?php esc_html_e( 'Last 7 Days', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="last_30_days" <?php selected( $settings['date_range_default'], 'last_30_days' ); ?>><?php esc_html_e( 'Last 30 Days', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="this_month" <?php selected( $settings['date_range_default'], 'this_month' ); ?>><?php esc_html_e( 'This Month', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="last_month" <?php selected( $settings['date_range_default'], 'last_month' ); ?>><?php esc_html_e( 'Last Month', 'smart-sales-reports-for-woocommerce' ); ?></option>
								<option value="this_year" <?php selected( $settings['date_range_default'], 'this_year' ); ?>><?php esc_html_e( 'This Year', 'smart-sales-reports-for-woocommerce' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Default date range when reports page loads.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="orders_per_page"><?php esc_html_e( 'Orders Per Page', 'smart-sales-reports-for-woocommerce' ); ?></label>
						</th>
						<td>
							<input type="number" name="smart_sales_reports_settings[orders_per_page]" id="orders_per_page" value="<?php echo esc_attr( $settings['orders_per_page'] ); ?>" min="1" step="1" />
							<p class="description"><?php esc_html_e( 'Number of orders to display per page in order reports.', 'smart-sales-reports-for-woocommerce' ); ?></p>
						</td>
					</tr>
				</tbody>
			</table>

			<?php submit_button( __( 'Save Settings', 'smart-sales-reports-for-woocommerce' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Get default dates based on preset.
	 *
	 * @since 1.0.0
	 * @param string $preset Date range preset.
	 * @return array Start and end dates.
	 */
	private function get_default_dates( $preset = 'last_30_days' ) {
		$today = gmdate( 'Y-m-d' );

		switch ( $preset ) {
			case 'today':
				return array(
					'start' => $today,
					'end'   => $today,
				);
			case 'yesterday':
				$yesterday = gmdate( 'Y-m-d', strtotime( '-1 day' ) );
				return array(
					'start' => $yesterday,
					'end'   => $yesterday,
				);
			case 'last_7_days':
				return array(
					'start' => gmdate( 'Y-m-d', strtotime( '-7 days' ) ),
					'end'   => $today,
				);
			case 'last_30_days':
				return array(
					'start' => gmdate( 'Y-m-d', strtotime( '-30 days' ) ),
					'end'   => $today,
				);
			case 'this_month':
				return array(
					'start' => gmdate( 'Y-m-01' ),
					'end'   => $today,
				);
			case 'last_month':
				$first_day_last_month = gmdate( 'Y-m-01', strtotime( 'first day of last month' ) );
				$last_day_last_month  = gmdate( 'Y-m-t', strtotime( 'last day of last month' ) );
				return array(
					'start' => $first_day_last_month,
					'end'   => $last_day_last_month,
				);
			case 'this_year':
				return array(
					'start' => gmdate( 'Y-01-01' ),
					'end'   => $today,
				);
			default:
				return array(
					'start' => gmdate( 'Y-m-d', strtotime( '-30 days' ) ),
					'end'   => $today,
				);
		}
	}

	/**
	 * Check if a report tab is valid (enabled).
	 *
	 * @since 1.0.0
	 * @param string $tab Tab key.
	 * @return bool True if valid, false otherwise.
	 */
	private function is_valid_report_tab( $tab ) {
		$validations = array(
			'sales'    => 'enable_sales_reports',
			'orders'   => 'enable_order_reports',
			'products' => 'enable_product_reports',
			'customers' => 'enable_customer_reports',
		);

		if ( isset( $validations[ $tab ] ) ) {
			return $this->settings->is_feature_enabled( $validations[ $tab ] );
		}

		return false;
	}
}

