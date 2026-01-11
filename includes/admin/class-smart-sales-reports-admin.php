<?php
/**
 * Admin Class
 *
 * Handles admin initialization and assets.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooSmart Reports Admin Class
 *
 * @since 1.0.0
 */
class Smart_Sales_Reports_Admin {

	/**
	 * Instance of this class.
	 *
	 * @var Smart_Sales_Reports_Admin
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Smart_Sales_Reports_Admin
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
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
	}

	/**
	 * Enqueue admin scripts.
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_scripts( $hook ) {
		// Only load on our reports page.
		if ( 'woocommerce_page_smart-sales-reports-for-woocommerce' !== $hook ) {
			return;
		}

		// Check if charts are enabled.
		$settings = get_option( 'smart_sales_reports_settings', array() );
		$charts_enabled = ! isset( $settings['enable_charts'] ) || $settings['enable_charts'] === 'yes';

		// Enqueue Chart.js if charts are enabled.
		if ( $charts_enabled ) {
			wp_enqueue_script(
				'chart-js',
				SMART_SALES_REPORTS_PLUGIN_URL . 'assets/js/chart.umd.min.js',
				array(),
				'4.4.0',
				true
			);
		}

		// Enqueue main reports script.
		wp_enqueue_script(
			'smart-sales-reports-admin',
			SMART_SALES_REPORTS_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			SMART_SALES_REPORTS_VERSION,
			true
		);

		// Localize script with data and nonce.
		wp_localize_script(
			'smart-sales-reports-admin',
			'smartSalesReports',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'smart-sales-reports-nonce' ),
				'chartsEnabled' => $charts_enabled,
				'strings'      => array(
					'loading'   => __( 'Loading...', 'smart-sales-reports-for-woocommerce' ),
					'error'     => __( 'An error occurred. Please try again.', 'smart-sales-reports-for-woocommerce' ),
					'noData'    => __( 'No data available for the selected period.', 'smart-sales-reports-for-woocommerce' ),
					'exporting' => __( 'Exporting...', 'smart-sales-reports-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Enqueue admin styles.
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_styles( $hook ) {
		// Only load on our reports page.
		if ( 'woocommerce_page_smart-sales-reports-for-woocommerce' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'smart-sales-reports-admin',
			SMART_SALES_REPORTS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			SMART_SALES_REPORTS_VERSION
		);
	}
}

