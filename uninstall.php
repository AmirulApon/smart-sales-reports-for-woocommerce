<?php
/**
 * Uninstall script for Smart Sales Reports
 *
 * This file is executed when the plugin is uninstalled.
 * It cleans up plugin data from the database.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

// Exit if uninstall not called from WordPress.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Check user capabilities.
if ( ! current_user_can( 'activate_plugins' ) ) {
	return;
}

// Delete plugin options.
delete_option( 'smart_sales_reports_settings' );

// Clear any cached data.
wp_cache_flush_group( 'smart_sales_reports' );

// Note: We do NOT delete WooCommerce order data as it belongs to WooCommerce.
// This plugin only reads existing data and does not modify order records.

