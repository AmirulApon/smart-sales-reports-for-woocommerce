<?php
/**
 * Export Class
 *
 * Handles CSV export functionality.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooSmart Reports Export Class
 *
 * @since 1.0.0
 */
class Smart_Sales_Reports_Export {

	/**
	 * Export report data to CSV.
	 *
	 * @since 1.0.0
	 * @param string $report_type Report type.
	 * @param string $start_date  Start date.
	 * @param string $end_date    End date.
	 * @param string $status      Order status filter.
	 * @return void
	 */
	public function export_csv( $report_type = 'sales', $start_date = '', $end_date = '', $status = '' ) {
		// Get report data.
		$core = new Smart_Sales_Reports_Core();
		$data = $core->get_report_data( $report_type, $start_date, $end_date, $status );

		// Generate filename.
		$filename = $this->generate_filename( $report_type, $start_date, $end_date );

		// Set headers for CSV download.
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// Open output stream.
		$output = fopen( 'php://output', 'w' );

		// Add BOM for Excel compatibility.
		fprintf( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

		// Export based on report type.
		switch ( $report_type ) {
			case 'sales':
				$this->export_sales_csv( $output, $data, $start_date, $end_date );
				break;
			case 'orders':
				$this->export_orders_csv( $output, $data );
				break;
			case 'products':
				$this->export_products_csv( $output, $data );
				break;
			case 'customers':
				$this->export_customers_csv( $output, $data );
				break;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Using php://output for browser download, WP_Filesystem not applicable here.
		fclose( $output );
		exit;
	}

	/**
	 * Export sales report to CSV.
	 *
	 * @since 1.0.0
	 * @param resource $output     Output stream.
	 * @param array    $data       Report data.
	 * @param string   $start_date Start date.
	 * @param string   $end_date   End date.
	 * @return void
	 */
	private function export_sales_csv( $output, $data, $start_date, $end_date ) {
		// Header row.
		fputcsv( $output, array( __( 'Sales Report', 'smart-sales-reports-for-woocommerce' ) ) );
		fputcsv( $output, array( __( 'Period:', 'smart-sales-reports-for-woocommerce' ) . ' ' . $start_date . ' - ' . $end_date ) );
		fputcsv( $output, array() ); // Empty row.

		// Summary metrics.
		fputcsv( $output, array( __( 'Summary', 'smart-sales-reports-for-woocommerce' ) ) );
		fputcsv(
			$output,
			array(
				__( 'Gross Sales', 'smart-sales-reports-for-woocommerce' ),
				wc_price( $data['gross_sales'] ),
			)
		);
		fputcsv(
			$output,
			array(
				__( 'Net Sales', 'smart-sales-reports-for-woocommerce' ),
				wc_price( $data['net_sales'] ),
			)
		);
		fputcsv(
			$output,
			array(
				__( 'Taxes', 'smart-sales-reports-for-woocommerce' ),
				wc_price( $data['taxes'] ),
			)
		);
		fputcsv(
			$output,
			array(
				__( 'Shipping', 'smart-sales-reports-for-woocommerce' ),
				wc_price( $data['shipping'] ),
			)
		);
		fputcsv(
			$output,
			array(
				__( 'Discounts', 'smart-sales-reports-for-woocommerce' ),
				wc_price( $data['discounts'] ),
			)
		);
		fputcsv(
			$output,
			array(
				__( 'Refunds', 'smart-sales-reports-for-woocommerce' ),
				wc_price( $data['refunds'] ),
			)
		);
		fputcsv(
			$output,
			array(
				__( 'Total Orders', 'smart-sales-reports-for-woocommerce' ),
				$data['total_orders'],
			)
		);
		fputcsv( $output, array() ); // Empty row.

		// Daily breakdown.
		if ( ! empty( $data['daily_breakdown'] ) ) {
			fputcsv( $output, array( __( 'Daily Breakdown', 'smart-sales-reports-for-woocommerce' ) ) );
			fputcsv(
				$output,
				array(
					__( 'Date', 'smart-sales-reports-for-woocommerce' ),
					__( 'Gross Sales', 'smart-sales-reports-for-woocommerce' ),
					__( 'Net Sales', 'smart-sales-reports-for-woocommerce' ),
					__( 'Taxes', 'smart-sales-reports-for-woocommerce' ),
					__( 'Shipping', 'smart-sales-reports-for-woocommerce' ),
					__( 'Discounts', 'smart-sales-reports-for-woocommerce' ),
					__( 'Orders', 'smart-sales-reports-for-woocommerce' ),
				)
			);

			foreach ( $data['daily_breakdown'] as $date => $day_data ) {
				fputcsv(
					$output,
					array(
						$date,
						$day_data['gross_sales'],
						$day_data['net_sales'],
						$day_data['taxes'],
						$day_data['shipping'],
						$day_data['discounts'],
						$day_data['orders'],
					)
				);
			}
			fputcsv( $output, array() ); // Empty row.
		}

		// Payment methods.
		if ( ! empty( $data['payment_methods'] ) ) {
			fputcsv( $output, array( __( 'Payment Methods', 'smart-sales-reports-for-woocommerce' ) ) );
			fputcsv(
				$output,
				array(
					__( 'Payment Method', 'smart-sales-reports-for-woocommerce' ),
					__( 'Total', 'smart-sales-reports-for-woocommerce' ),
				)
			);

			arsort( $data['payment_methods'] );
			foreach ( $data['payment_methods'] as $method => $total ) {
				fputcsv(
					$output,
					array(
						$method,
						$total,
					)
				);
			}
		}
	}

	/**
	 * Export orders report to CSV.
	 *
	 * @since 1.0.0
	 * @param resource $output Output stream.
	 * @param array    $data   Report data.
	 * @return void
	 */
	private function export_orders_csv( $output, $data ) {
		fputcsv( $output, array( __( 'Orders Report', 'smart-sales-reports-for-woocommerce' ) ) );
		fputcsv( $output, array( __( 'Total Orders:', 'smart-sales-reports-for-woocommerce' ) . ' ' . $data['total_orders'] ) );
		fputcsv( $output, array() ); // Empty row.

		// Orders by status.
		if ( ! empty( $data['by_status'] ) ) {
			fputcsv( $output, array( __( 'Orders by Status', 'smart-sales-reports-for-woocommerce' ) ) );
			fputcsv(
				$output,
				array(
					__( 'Status', 'smart-sales-reports-for-woocommerce' ),
					__( 'Count', 'smart-sales-reports-for-woocommerce' ),
				)
			);

			arsort( $data['by_status'] );
			foreach ( $data['by_status'] as $status => $count ) {
				fputcsv(
					$output,
					array(
						ucfirst( str_replace( 'wc-', '', $status ) ),
						$count,
					)
				);
			}
			fputcsv( $output, array() ); // Empty row.
		}

		// Orders by payment method.
		if ( ! empty( $data['by_payment'] ) ) {
			fputcsv( $output, array( __( 'Orders by Payment Method', 'smart-sales-reports-for-woocommerce' ) ) );
			fputcsv(
				$output,
				array(
					__( 'Payment Method', 'smart-sales-reports-for-woocommerce' ),
					__( 'Count', 'smart-sales-reports-for-woocommerce' ),
				)
			);

			arsort( $data['by_payment'] );
			foreach ( $data['by_payment'] as $method => $count ) {
				fputcsv(
					$output,
					array(
						$method,
						$count,
					)
				);
			}
		}
	}

	/**
	 * Export products report to CSV.
	 *
	 * @since 1.0.0
	 * @param resource $output Output stream.
	 * @param array    $data   Report data.
	 * @return void
	 */
	private function export_products_csv( $output, $data ) {
		fputcsv( $output, array( __( 'Products Report', 'smart-sales-reports-for-woocommerce' ) ) );
		fputcsv( $output, array( __( 'Total Revenue:', 'smart-sales-reports-for-woocommerce' ) . ' ' . wc_price( $data['total_revenue'] ) ) );
		fputcsv( $output, array() ); // Empty row.

		// Top products.
		if ( ! empty( $data['products'] ) ) {
			fputcsv( $output, array( __( 'Top Products', 'smart-sales-reports-for-woocommerce' ) ) );
			fputcsv(
				$output,
				array(
					__( 'Product Name', 'smart-sales-reports-for-woocommerce' ),
					__( 'Revenue', 'smart-sales-reports-for-woocommerce' ),
					__( 'Quantity Sold', 'smart-sales-reports-for-woocommerce' ),
				)
			);

			foreach ( $data['products'] as $product_data ) {
				fputcsv(
					$output,
					array(
						$product_data['name'],
						$product_data['revenue'],
						$product_data['quantity'],
					)
				);
			}
			fputcsv( $output, array() ); // Empty row.
		}

		// Categories.
		if ( ! empty( $data['categories'] ) ) {
			fputcsv( $output, array( __( 'Revenue by Category', 'smart-sales-reports-for-woocommerce' ) ) );
			fputcsv(
				$output,
				array(
					__( 'Category', 'smart-sales-reports-for-woocommerce' ),
					__( 'Revenue', 'smart-sales-reports-for-woocommerce' ),
				)
			);

			foreach ( $data['categories'] as $category_data ) {
				fputcsv(
					$output,
					array(
						$category_data['name'],
						$category_data['revenue'],
					)
				);
			}
		}
	}

	/**
	 * Export customers report to CSV.
	 *
	 * @since 1.0.0
	 * @param resource $output Output stream.
	 * @param array    $data   Report data.
	 * @return void
	 */
	private function export_customers_csv( $output, $data ) {
		fputcsv( $output, array( __( 'Customers Report', 'smart-sales-reports-for-woocommerce' ) ) );
		fputcsv( $output, array( __( 'Total Customers:', 'smart-sales-reports-for-woocommerce' ) . ' ' . $data['total_customers'] ) );
		fputcsv( $output, array( __( 'New Customers:', 'smart-sales-reports-for-woocommerce' ) . ' ' . $data['new_customers'] ) );
		fputcsv( $output, array( __( 'Returning Customers:', 'smart-sales-reports-for-woocommerce' ) . ' ' . $data['returning_customers'] ) );
		fputcsv( $output, array() ); // Empty row.

		// Top customers.
		if ( ! empty( $data['customers'] ) ) {
			fputcsv( $output, array( __( 'Top Customers', 'smart-sales-reports-for-woocommerce' ) ) );
			fputcsv(
				$output,
				array(
					__( 'Customer Name', 'smart-sales-reports-for-woocommerce' ),
					__( 'Email', 'smart-sales-reports-for-woocommerce' ),
					__( 'Revenue', 'smart-sales-reports-for-woocommerce' ),
					__( 'Orders', 'smart-sales-reports-for-woocommerce' ),
					__( 'Customer Type', 'smart-sales-reports-for-woocommerce' ),
				)
			);

			foreach ( $data['customers'] as $customer_data ) {
				fputcsv(
					$output,
					array(
						$customer_data['name'],
						$customer_data['email'],
						$customer_data['revenue'],
						$customer_data['orders'],
						$customer_data['is_new'] ? __( 'New', 'smart-sales-reports-for-woocommerce' ) : __( 'Returning', 'smart-sales-reports-for-woocommerce' ),
					)
				);
			}
		}
	}

	/**
	 * Generate CSV filename.
	 *
	 * @since 1.0.0
	 * @param string $report_type Report type.
	 * @param string $start_date  Start date.
	 * @param string $end_date    End date.
	 * @return string Filename.
	 */
	private function generate_filename( $report_type, $start_date, $end_date ) {
		$site_name = sanitize_file_name( get_bloginfo( 'name' ) );
		$date      = gmdate( 'Y-m-d' );
		$filename  = sprintf(
			'woosmart-%s-report-%s-%s-%s.csv',
			$report_type,
			$start_date,
			$end_date,
			$date
		);

		return $filename;
	}
}

