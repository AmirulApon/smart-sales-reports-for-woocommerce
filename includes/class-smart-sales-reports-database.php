<?php
/**
 * Database Query Class
 *
 * Handles all database queries for reports with optimized queries.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Smart Sales Reports Database Class
 *
 * @since 1.0.0
 */
class Smart_Sales_Reports_Database {

	/**
	 * Get orders by date range and status.
	 *
	 * @since 1.0.0
	 * @param string $start_date Start date (Y-m-d).
	 * @param string $end_date   End date (Y-m-d).
	 * @param array  $statuses   Order statuses to filter.
	 * @return array Order objects.
	 */
	public function get_orders_by_date_range( $start_date, $end_date, $statuses = array() ) {
		global $wpdb;

		// Sanitize and validate date inputs.
		$start_date = sanitize_text_field( $start_date );
		$end_date   = sanitize_text_field( $end_date );

		// Validate date format (Y-m-d).
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start_date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end_date ) ) {
			return array();
		}

		// Validate statuses against whitelist of valid WooCommerce order statuses.
		$valid_wc_statuses = array(
			'wc-pending',
			'wc-processing',
			'wc-on-hold',
			'wc-completed',
			'wc-cancelled',
			'wc-refunded',
			'wc-failed',
		);

		$valid_statuses = array();
		if ( ! empty( $statuses ) && is_array( $statuses ) ) {
			foreach ( $statuses as $status ) {
				// Sanitize and validate against whitelist.
				$status = sanitize_text_field( $status );
				if ( in_array( $status, $valid_wc_statuses, true ) ) {
					$valid_statuses[] = $status;
				}
			}
		}

		// Build the query with proper preparation.
		$start_datetime = $start_date . ' 00:00:00';
		$end_datetime   = gmdate( 'Y-m-d', strtotime( $end_date . ' +1 day' ) ) . ' 00:00:00';

		// Build query with all placeholders in one prepared statement.
		if ( ! empty( $valid_statuses ) ) {
			// Build placeholders for IN clause.
			$placeholders = implode( ',', array_fill( 0, count( $valid_statuses ), '%s' ) );
			
			// Build query string with all placeholders.
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			// Placeholders are completed via call_user_func_array below with validated status values.
			$query_string = "SELECT p.ID
				FROM {$wpdb->posts} p
				WHERE p.post_type = 'shop_order'
					AND p.post_date >= %s
					AND p.post_date < %s
					AND p.post_status IN ($placeholders)
				ORDER BY p.post_date ASC";
			
			// Prepare with all values: dates first, then statuses.
			// Use call_user_func_array to pass array as variadic arguments.
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			// Query is properly prepared via call_user_func_array with whitelist-validated values.
			$prepare_args = array_merge( array( $query_string, $start_datetime, $end_datetime ), $valid_statuses );
			$query       = call_user_func_array( array( $wpdb, 'prepare' ), $prepare_args );
		} else {
			$query = $wpdb->prepare(
				"SELECT p.ID
				FROM {$wpdb->posts} p
				WHERE p.post_type = 'shop_order'
					AND p.post_date >= %s
					AND p.post_date < %s
				ORDER BY p.post_date ASC",
				$start_datetime,
				$end_datetime
			);
		}

		// Use object caching if available.
		$cache_key = 'smart_sales_reports_orders_' . md5( $query );
		$results   = wp_cache_get( $cache_key, 'smart_sales_reports' );

		if ( false === $results ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
			// Query is properly prepared above using $wpdb->prepare() via call_user_func_array.
			// All inputs are sanitized and validated: dates are sanitized and regex-validated,
			// statuses are sanitized and whitelist-validated before being passed to prepare().
			$results = $wpdb->get_results( $query );
			wp_cache_set( $cache_key, $results, 'smart_sales_reports', HOUR_IN_SECONDS );
		}

		return $results ? $results : array();
	}

	/**
	 * Get customer first order dates.
	 *
	 * @since 1.0.0
	 * @param string $before_date Get first orders before this date.
	 * @return array Customer IDs/emails mapped to first order dates.
	 */
	public function get_customer_first_orders( $before_date = '' ) {
		global $wpdb;

		// Build the query with proper preparation.
		if ( ! empty( $before_date ) ) {
			$before_datetime = $before_date . ' 00:00:00';
			$query           = $wpdb->prepare(
				"SELECT 
					COALESCE(om_user.meta_value, om_email.meta_value) as customer_key,
					MIN(p.post_date) as first_order_date
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} om_user ON p.ID = om_user.post_id AND om_user.meta_key = '_customer_user'
				LEFT JOIN {$wpdb->postmeta} om_email ON p.ID = om_email.post_id AND om_email.meta_key = '_billing_email'
				WHERE p.post_type = 'shop_order'
					AND p.post_status IN ('wc-completed', 'wc-processing', 'wc-on-hold')
					AND p.post_date < %s
					AND (om_user.meta_value IS NOT NULL OR om_email.meta_value IS NOT NULL)
				GROUP BY customer_key",
				$before_datetime
			);
		} else {
			$query = "SELECT 
				COALESCE(om_user.meta_value, om_email.meta_value) as customer_key,
				MIN(p.post_date) as first_order_date
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} om_user ON p.ID = om_user.post_id AND om_user.meta_key = '_customer_user'
			LEFT JOIN {$wpdb->postmeta} om_email ON p.ID = om_email.post_id AND om_email.meta_key = '_billing_email'
			WHERE p.post_type = 'shop_order'
				AND p.post_status IN ('wc-completed', 'wc-processing', 'wc-on-hold')
				AND (om_user.meta_value IS NOT NULL OR om_email.meta_value IS NOT NULL)
			GROUP BY customer_key";
		}

		$cache_key = 'smart_sales_reports_first_orders_' . md5( $query );
		$results   = wp_cache_get( $cache_key, 'smart_sales_reports' );

		if ( false === $results ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			// Query is properly prepared above when date filter is present, or uses hardcoded safe values.
			$raw_results = $wpdb->get_results( $query );
			$results     = array();
			foreach ( $raw_results as $row ) {
				if ( ! empty( $row->customer_key ) ) {
					$results[ $row->customer_key ] = gmdate( 'Y-m-d', strtotime( $row->first_order_date ) );
				}
			}
			wp_cache_set( $cache_key, $results, 'smart_sales_reports', DAY_IN_SECONDS );
		}

		return $results ? $results : array();
	}

	/**
	 * Clear report cache.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function clear_cache() {
		wp_cache_flush_group( 'smart_sales_reports' );
	}
}

