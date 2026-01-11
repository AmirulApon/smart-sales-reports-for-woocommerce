<?php
/**
 * Settings Class
 *
 * Handles plugin settings with flexible feature toggles.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooSmart Reports Settings Class
 *
 * @since 1.0.0
 */
class Smart_Sales_Reports_Settings {

	/**
	 * Instance of this class.
	 *
	 * @var Smart_Sales_Reports_Settings
	 */
	private static $instance = null;

	/**
	 * Default settings.
	 *
	 * @var array
	 */
	private $default_settings = array(
		'enable_charts'           => 'yes',
		'enable_export'           => 'yes',
		'enable_sales_reports'    => 'yes',
		'enable_order_reports'    => 'yes',
		'enable_product_reports'  => 'yes',
		'enable_customer_reports' => 'yes',
		'enable_daily_breakdown'  => 'yes',
		'enable_payment_methods'  => 'yes',
		'chart_type_default'      => 'line',
		'orders_per_page'         => 20,
		'date_range_default'      => 'last_30_days',
	);

	/**
	 * Get singleton instance.
	 *
	 * @return Smart_Sales_Reports_Settings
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
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_smart_sales_reports_save_settings', array( $this, 'save_settings' ) );
	}

	/**
	 * Register settings.
	 *
	 * @since 1.0.0
	 */
	public function register_settings() {
		register_setting(
			'smart_sales_reports_settings',
			'smart_sales_reports_settings',
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => $this->default_settings,
			)
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @since 1.0.0
	 * @param array $input Raw settings input.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Feature toggles (yes/no).
		$toggle_fields = array(
			'enable_charts',
			'enable_export',
			'enable_sales_reports',
			'enable_order_reports',
			'enable_product_reports',
			'enable_customer_reports',
			'enable_daily_breakdown',
			'enable_payment_methods',
		);

		foreach ( $toggle_fields as $field ) {
			$sanitized[ $field ] = isset( $input[ $field ] ) && 'yes' === $input[ $field ] ? 'yes' : 'no';
		}

		// Chart type default.
		$valid_chart_types = array( 'line', 'bar', 'pie', 'area' );
		if ( isset( $input['chart_type_default'] ) && in_array( $input['chart_type_default'], $valid_chart_types, true ) ) {
			$sanitized['chart_type_default'] = $input['chart_type_default'];
		} else {
			$sanitized['chart_type_default'] = $this->default_settings['chart_type_default'];
		}

		// Orders per page.
		$sanitized['orders_per_page'] = isset( $input['orders_per_page'] ) ? absint( $input['orders_per_page'] ) : $this->default_settings['orders_per_page'];
		if ( $sanitized['orders_per_page'] < 1 ) {
			$sanitized['orders_per_page'] = 20;
		}

		// Date range default.
		$valid_date_ranges = array( 'today', 'yesterday', 'last_7_days', 'last_30_days', 'this_month', 'last_month', 'this_year', 'custom' );
		if ( isset( $input['date_range_default'] ) && in_array( $input['date_range_default'], $valid_date_ranges, true ) ) {
			$sanitized['date_range_default'] = $input['date_range_default'];
		} else {
			$sanitized['date_range_default'] = $this->default_settings['date_range_default'];
		}

		return $sanitized;
	}

	/**
	 * Save settings.
	 *
	 * @since 1.0.0
	 */
	public function save_settings() {
		// Extract and verify nonce.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		// Nonce verification doesn't require sanitization, only unslashing.
		$nonce = isset( $_POST['smart_sales_reports_settings_nonce'] ) ? wp_unslash( $_POST['smart_sales_reports_settings_nonce'] ) : '';
		if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'smart_sales_reports_save_settings' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'smart-sales-reports-for-woocommerce' ) );
		}

		// Check capability.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'smart-sales-reports-for-woocommerce' ) );
		}

		// Get and sanitize settings.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		// Settings are unslashed here and then sanitized via sanitize_settings() method below.
		$raw_settings = isset( $_POST['smart_sales_reports_settings'] ) ? wp_unslash( $_POST['smart_sales_reports_settings'] ) : array();
		$settings     = $this->sanitize_settings( $raw_settings );

		// Merge with defaults.
		$settings = wp_parse_args( $settings, $this->default_settings );

		// Save settings.
		update_option( 'smart_sales_reports_settings', $settings );

		// Clear cache.
		$database = new Smart_Sales_Reports_Database();
		$database->clear_cache();

		// Redirect back with success message.
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'smart-sales-reports-for-woocommerce',
					'tab'     => 'settings',
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Get setting value.
	 *
	 * @since 1.0.0
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value if not found.
	 * @return mixed Setting value.
	 */
	public function get_setting( $key, $default = null ) {
		$settings = get_option( 'smart_sales_reports_settings', $this->default_settings );

		if ( isset( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}

		if ( isset( $this->default_settings[ $key ] ) ) {
			return $this->default_settings[ $key ];
		}

		return $default;
	}

	/**
	 * Check if a feature is enabled.
	 *
	 * @since 1.0.0
	 * @param string $feature Feature key.
	 * @return bool True if enabled, false otherwise.
	 */
	public function is_feature_enabled( $feature ) {
		return 'yes' === $this->get_setting( $feature, 'no' );
	}

	/**
	 * Get all settings.
	 *
	 * @since 1.0.0
	 * @return array All settings.
	 */
	public function get_all_settings() {
		return wp_parse_args( get_option( 'smart_sales_reports_settings', array() ), $this->default_settings );
	}
}

