<?php
/**
 * Plugin Name: Smart Sales Reports for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/smart-sales-reports-for-woocommerce
 * Description: A powerful yet easy-to-use reporting plugin that helps store owners generate accurate, banking-grade sales reports from their WooCommerce stores. Provides clear tables, visual charts, and exportable reports.
 * Version: 1.0.0
 * Author: Dream Carnival
 * Author URI: https://profiles.wordpress.org/dreamscarnival/
 * Text Domain: smart-sales-reports-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * 
 *
 * @package Smart_Sales_Reports
 * @version 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Smart Sales Reports Class
 *
 * @since 1.0.0
 */
final class Smart_Sales_Reports {

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	const VERSION = '1.0.0';

	/**
	 * Minimum WooCommerce version required.
	 *
	 * @var string
	 */
	const MIN_WC_VERSION = '7.0';

	/**
	 * Minimum PHP version required.
	 *
	 * @var string
	 */
	const MIN_PHP_VERSION = '7.4';

	/**
	 * Instance of this class.
	 *
	 * @var Smart_Sales_Reports
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @return Smart_Sales_Reports
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->define_constants();
		$this->check_requirements();
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Define plugin constants.
	 *
	 * @since 1.0.0
	 */
	private function define_constants() {
		$this->define( 'SMART_SALES_REPORTS_VERSION', self::VERSION );
		$this->define( 'SMART_SALES_REPORTS_PLUGIN_FILE', __FILE__ );
		$this->define( 'SMART_SALES_REPORTS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
		$this->define( 'SMART_SALES_REPORTS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
		$this->define( 'SMART_SALES_REPORTS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
	}

	/**
	 * Define constant if not already set.
	 *
	 * @param string $name  Constant name. Must be prefixed with SMART_SALES_REPORTS_.
	 * @param mixed  $value Constant value.
	 */
	private function define( $name, $value ) {
		if ( ! defined( $name ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound
			// All constants passed to this method are prefixed with SMART_SALES_REPORTS_.
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound
			define( $name, $value );
		}
	}

	/**
	 * Check plugin requirements.
	 *
	 * @since 1.0.0
	 */
	private function check_requirements() {
		// Check PHP version.
		if ( version_compare( PHP_VERSION, self::MIN_PHP_VERSION, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'php_version_notice' ) );
			add_action( 'admin_init', array( $this, 'deactivate_plugin' ) );
			return;
		}

		// Delay WooCommerce check until plugins are loaded.
		add_action( 'plugins_loaded', array( $this, 'check_woocommerce_requirements' ), 20 );
	}

	/**
	 * Check WooCommerce requirements after plugins are loaded.
	 *
	 * @since 1.0.0
	 */
	public function check_woocommerce_requirements() {
		// Check if WooCommerce plugin is active.
		if ( ! $this->is_woocommerce_active() ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			add_action( 'admin_init', array( $this, 'deactivate_plugin' ) );
			return;
		}

		// Check WooCommerce version (only if WooCommerce is loaded).
		if ( function_exists( 'WC' ) && is_object( WC() ) && isset( WC()->version ) ) {
			if ( version_compare( WC()->version, self::MIN_WC_VERSION, '<' ) ) {
				add_action( 'admin_notices', array( $this, 'woocommerce_version_notice' ) );
				add_action( 'admin_init', array( $this, 'deactivate_plugin' ) );
				return;
			}
		}
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @since 1.0.0
	 * @return bool True if WooCommerce is active, false otherwise.
	 */
	private function is_woocommerce_active() {
		// Check if WooCommerce class exists (most reliable).
		if ( class_exists( 'WooCommerce' ) ) {
			return true;
		}

		// Fallback: Check if WooCommerce plugin is active.
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		// Check common WooCommerce plugin paths.
		$woocommerce_paths = array(
			'woocommerce/woocommerce.php',
			'WooCommerce/woocommerce.php',
		);

		foreach ( $woocommerce_paths as $path ) {
			if ( is_plugin_active( $path ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Deactivate plugin if requirements are not met.
	 *
	 * @since 1.0.0
	 */
	public function deactivate_plugin() {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		deactivate_plugins( SMART_SALES_REPORTS_PLUGIN_BASENAME );
	}

	/**
	 * Include required files.
	 *
	 * @since 1.0.0
	 */
	private function includes() {
		// Core classes.
		require_once SMART_SALES_REPORTS_PLUGIN_DIR . 'includes/class-smart-sales-reports-core.php';
		require_once SMART_SALES_REPORTS_PLUGIN_DIR . 'includes/class-smart-sales-reports-database.php';

		// Admin classes.
		if ( is_admin() ) {
			require_once SMART_SALES_REPORTS_PLUGIN_DIR . 'includes/admin/class-smart-sales-reports-admin.php';
			require_once SMART_SALES_REPORTS_PLUGIN_DIR . 'includes/admin/class-smart-sales-reports-settings.php';
			require_once SMART_SALES_REPORTS_PLUGIN_DIR . 'includes/admin/class-smart-sales-reports-menu.php';
			require_once SMART_SALES_REPORTS_PLUGIN_DIR . 'includes/admin/class-smart-sales-reports-charts.php';
			require_once SMART_SALES_REPORTS_PLUGIN_DIR . 'includes/admin/class-smart-sales-reports-export.php';
		}
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		// Declare WooCommerce compatibility.
		add_action( 'before_woocommerce_init', array( $this, 'declare_woocommerce_compatibility' ) );

		// Initialize admin.
		if ( is_admin() ) {
			add_action( 'init', array( $this, 'init_admin' ) );
		}

		// AJAX handlers.
		add_action( 'wp_ajax_smart_sales_reports_get_data', array( $this, 'ajax_get_report_data' ) );
		add_action( 'wp_ajax_smart_sales_reports_export_csv', array( $this, 'ajax_export_csv' ) );
	}

	/**
	 * Declare WooCommerce compatibility.
	 *
	 * @since 1.0.0
	 */
	public function declare_woocommerce_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SMART_SALES_REPORTS_PLUGIN_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SMART_SALES_REPORTS_PLUGIN_FILE, true );
		}
	}

	/**
	 * Initialize admin.
	 *
	 * @since 1.0.0
	 */
	public function init_admin() {
		Smart_Sales_Reports_Admin::instance();
		Smart_Sales_Reports_Settings::instance();
		Smart_Sales_Reports_Menu::instance();
	}

	/**
	 * AJAX handler for getting report data.
	 *
	 * @since 1.0.0
	 */
	public function ajax_get_report_data() {
		check_ajax_referer( 'smart-sales-reports-nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'smart-sales-reports-for-woocommerce' ) ) );
		}

		$report_type = isset( $_POST['report_type'] ) ? sanitize_text_field( wp_unslash( $_POST['report_type'] ) ) : 'sales';
		$start_date  = isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) : '';
		$end_date    = isset( $_POST['end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) : '';
		$status      = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '';
		$chart_type  = isset( $_POST['chart_type'] ) ? sanitize_text_field( wp_unslash( $_POST['chart_type'] ) ) : 'line';

		$core = new Smart_Sales_Reports_Core();
		$data = $core->get_report_data( $report_type, $start_date, $end_date, $status );

		wp_send_json_success( $data );
	}

	/**
	 * AJAX handler for CSV export.
	 *
	 * @since 1.0.0
	 */
	public function ajax_export_csv() {
		// Verify nonce (can be POST or GET for form submission).
		if ( isset( $_POST['nonce'] ) ) {
			check_ajax_referer( 'smart-sales-reports-nonce', 'nonce' );
		} else {
			wp_die( esc_html__( 'Security check failed.', 'smart-sales-reports-for-woocommerce' ) );
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'smart-sales-reports-for-woocommerce' ) );
		}

		$report_type = isset( $_POST['report_type'] ) ? sanitize_text_field( wp_unslash( $_POST['report_type'] ) ) : 'sales';
		$start_date  = isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) : '';
		$end_date    = isset( $_POST['end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) : '';
		$status      = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : '';

		$export = new Smart_Sales_Reports_Export();
		$export->export_csv( $report_type, $start_date, $end_date, $status );
	}

	/**
	 * Display PHP version notice.
	 *
	 * @since 1.0.0
	 */
	public function php_version_notice() {
		?>
		<div class="error">
			<p>
				<?php
				printf(
					/* translators: %1$s: Minimum PHP version, %2$s: Current PHP version */
					esc_html__( 'Smart Sales Reports requires PHP version %1$s or higher. You are running version %2$s. The plugin has been deactivated.', 'smart-sales-reports-for-woocommerce' ),
					esc_html( self::MIN_PHP_VERSION ),
					esc_html( PHP_VERSION )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Display WooCommerce missing notice.
	 *
	 * @since 1.0.0
	 */
	public function woocommerce_missing_notice() {
		?>
		<div class="error">
			<p>
				<?php
				esc_html_e( 'Smart Sales Reports requires WooCommerce to be installed and active. The plugin has been deactivated.', 'smart-sales-reports-for-woocommerce' );
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Display WooCommerce version notice.
	 *
	 * @since 1.0.0
	 */
	public function woocommerce_version_notice() {
		?>
		<div class="error">
			<p>
				<?php
				printf(
					/* translators: %s: WooCommerce version */
					esc_html__( 'Smart Sales Reports requires WooCommerce version %s or higher. Please update WooCommerce. The plugin has been deactivated.', 'smart-sales-reports-for-woocommerce' ),
					esc_html( self::MIN_WC_VERSION )
				);
				?>
			</p>
		</div>
		<?php
	}
}

/**
 * Main instance of Smart_Sales_Reports.
 *
 * @return Smart_Sales_Reports
 */
function smart_sales_reports() {
	return Smart_Sales_Reports::instance();
}

// Initialize the plugin.
smart_sales_reports();

