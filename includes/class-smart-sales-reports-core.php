<?php
/**
 * Core Reports Class
 *
 * Handles all report data calculations and retrieval with banking-grade accuracy.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Smart Sales Reports Core Class
 *
 * @since 1.0.0
 */
class Smart_Sales_Reports_Core {

	/**
	 * Database instance.
	 *
	 * @var Smart_Sales_Reports_Database
	 */
	private $database;

	/**
	 * Valid financial order statuses (banking-style).
	 *
	 * @var array
	 */
	private $valid_statuses = array(
		'wc-completed',
		'wc-processing',
		'wc-on-hold',
	);

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->database = new Smart_Sales_Reports_Database();
	}

	/**
	 * Get report data based on type and filters.
	 *
	 * @since 1.0.0
	 * @param string $report_type Report type (sales, orders, products, customers).
	 * @param string $start_date  Start date (Y-m-d).
	 * @param string $end_date    End date (Y-m-d).
	 * @param string $status      Order status filter.
	 * @return array Report data.
	 */
	public function get_report_data( $report_type = 'sales', $start_date = '', $end_date = '', $status = '' ) {
		// Validate dates.
		$dates = $this->validate_dates( $start_date, $end_date );

		// Determine status filter.
		$status_filter = $this->get_status_filter( $status );

		switch ( $report_type ) {
			case 'sales':
				return $this->get_sales_report( $dates['start'], $dates['end'], $status_filter );
			case 'orders':
				return $this->get_orders_report( $dates['start'], $dates['end'], $status_filter );
			case 'products':
				return $this->get_products_report( $dates['start'], $dates['end'], $status_filter );
			case 'customers':
				return $this->get_customers_report( $dates['start'], $dates['end'], $status_filter );
			default:
				return $this->get_sales_report( $dates['start'], $dates['end'], $status_filter );
		}
	}

	/**
	 * Get sales report with banking-grade accuracy.
	 *
	 * @since 1.0.0
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @param array  $statuses   Status filter.
	 * @return array Sales report data.
	 */
	public function get_sales_report( $start_date, $end_date, $statuses = array() ) {
		if ( empty( $statuses ) ) {
			$statuses = $this->valid_statuses;
		}

		// Get orders in date range with valid statuses.
		$orders = $this->database->get_orders_by_date_range( $start_date, $end_date, $statuses );

		$report_data = array(
			'gross_sales'     => 0,
			'net_sales'       => 0,
			'taxes'           => 0,
			'shipping'        => 0,
			'discounts'       => 0,
			'refunds'         => 0,
			'total_orders'    => 0,
			'payment_methods' => array(),
			'daily_breakdown' => array(),
			'labels'          => array(),
			'values'          => array(),
		);

		foreach ( $orders as $order ) {
			$order_obj = wc_get_order( $order->ID );
			if ( ! $order_obj ) {
				continue;
			}

			$order_date = $order_obj->get_date_created()->date( 'Y-m-d' );

			// Gross sales (total before refunds).
			$gross = floatval( $order_obj->get_total() ) + floatval( $order_obj->get_total_refunded() );
			$report_data['gross_sales'] += $gross;

			// Net sales (after refunds).
			$net = floatval( $order_obj->get_total() );
			$report_data['net_sales'] += $net;

			// Taxes collected.
			$tax = floatval( $order_obj->get_total_tax() );
			$report_data['taxes'] += $tax;

			// Shipping income.
			$shipping = floatval( $order_obj->get_shipping_total() );
			$report_data['shipping'] += $shipping;

			// Discounts applied.
			$discount = abs( floatval( $order_obj->get_total_discount() ) );
			$report_data['discounts'] += $discount;

			// Refunds.
			$refunded = floatval( $order_obj->get_total_refunded() );
			$report_data['refunds'] += $refunded;

			$report_data['total_orders']++;

			// Payment method tracking.
			$payment_method = $order_obj->get_payment_method();
			if ( empty( $payment_method ) ) {
				$payment_method = __( 'Unknown', 'smart-sales-reports-for-woocommerce' );
			}
			if ( ! isset( $report_data['payment_methods'][ $payment_method ] ) ) {
				$report_data['payment_methods'][ $payment_method ] = 0;
			}
			$report_data['payment_methods'][ $payment_method ] += $net;

			// Daily breakdown.
			if ( ! isset( $report_data['daily_breakdown'][ $order_date ] ) ) {
				$report_data['daily_breakdown'][ $order_date ] = array(
					'gross_sales' => 0,
					'net_sales'   => 0,
					'taxes'       => 0,
					'shipping'    => 0,
					'discounts'   => 0,
					'orders'      => 0,
				);
			}
			$report_data['daily_breakdown'][ $order_date ]['gross_sales'] += $gross;
			$report_data['daily_breakdown'][ $order_date ]['net_sales'] += $net;
			$report_data['daily_breakdown'][ $order_date ]['taxes'] += $tax;
			$report_data['daily_breakdown'][ $order_date ]['shipping'] += $shipping;
			$report_data['daily_breakdown'][ $order_date ]['discounts'] += $discount;
			$report_data['daily_breakdown'][ $order_date ]['orders']++;
		}

		// Sort daily breakdown by date.
		ksort( $report_data['daily_breakdown'] );

		// Prepare chart data (daily net sales).
		foreach ( $report_data['daily_breakdown'] as $date => $day_data ) {
			$report_data['labels'][] = date_i18n( get_option( 'date_format' ), strtotime( $date ) );
			$report_data['values'][] = $day_data['net_sales'];
		}

		// Round all values to 2 decimal places for accuracy.
		$report_data['gross_sales'] = round( $report_data['gross_sales'], 2 );
		$report_data['net_sales']   = round( $report_data['net_sales'], 2 );
		$report_data['taxes']       = round( $report_data['taxes'], 2 );
		$report_data['shipping']    = round( $report_data['shipping'], 2 );
		$report_data['discounts']   = round( $report_data['discounts'], 2 );
		$report_data['refunds']     = round( $report_data['refunds'], 2 );

		return $report_data;
	}

	/**
	 * Get orders report.
	 *
	 * @since 1.0.0
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @param array  $statuses   Status filter.
	 * @return array Orders report data.
	 */
	public function get_orders_report( $start_date, $end_date, $statuses = array() ) {
		if ( empty( $statuses ) ) {
			$statuses = array(); // All statuses for orders report.
		}

		$orders = $this->database->get_orders_by_date_range( $start_date, $end_date, $statuses );

		$report_data = array(
			'by_status'     => array(),
			'by_payment'    => array(),
			'by_country'    => array(),
			'by_state'      => array(),
			'total_orders'  => 0,
			'labels'        => array(),
			'values'        => array(),
		);

		foreach ( $orders as $order ) {
			$order_obj = wc_get_order( $order->ID );
			if ( ! $order_obj ) {
				continue;
			}

			$report_data['total_orders']++;

			// By status.
			$order_status = $order_obj->get_status();
			if ( ! isset( $report_data['by_status'][ $order_status ] ) ) {
				$report_data['by_status'][ $order_status ] = 0;
			}
			$report_data['by_status'][ $order_status ]++;

			// By payment method.
			$payment_method = $order_obj->get_payment_method() ?: __( 'Unknown', 'smart-sales-reports-for-woocommerce' );
			if ( ! isset( $report_data['by_payment'][ $payment_method ] ) ) {
				$report_data['by_payment'][ $payment_method ] = 0;
			}
			$report_data['by_payment'][ $payment_method ]++;

			// By country.
			$country = $order_obj->get_billing_country() ?: __( 'Unknown', 'smart-sales-reports-for-woocommerce' );
			if ( ! isset( $report_data['by_country'][ $country ] ) ) {
				$report_data['by_country'][ $country ] = 0;
			}
			$report_data['by_country'][ $country ]++;

			// By state.
			$state = $order_obj->get_billing_state() ?: __( 'Unknown', 'smart-sales-reports-for-woocommerce' );
			$state_key = $country . ' - ' . $state;
			if ( ! isset( $report_data['by_state'][ $state_key ] ) ) {
				$report_data['by_state'][ $state_key ] = 0;
			}
			$report_data['by_state'][ $state_key ]++;
		}

		// Prepare chart data (orders by status).
		foreach ( $report_data['by_status'] as $status => $count ) {
			$report_data['labels'][] = ucfirst( str_replace( 'wc-', '', $status ) );
			$report_data['values'][] = $count;
		}

		return $report_data;
	}

	/**
	 * Get products report.
	 *
	 * @since 1.0.0
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @param array  $statuses   Status filter.
	 * @return array Products report data.
	 */
	public function get_products_report( $start_date, $end_date, $statuses = array() ) {
		if ( empty( $statuses ) ) {
			$statuses = $this->valid_statuses;
		}

		$orders = $this->database->get_orders_by_date_range( $start_date, $end_date, $statuses );

		$report_data = array(
			'products'      => array(),
			'categories'    => array(),
			'total_revenue' => 0,
			'labels'        => array(),
			'values'        => array(),
		);

		foreach ( $orders as $order ) {
			$order_obj = wc_get_order( $order->ID );
			if ( ! $order_obj ) {
				continue;
			}

			foreach ( $order_obj->get_items() as $item_id => $item ) {
				$product_id = $item->get_product_id();
				$product    = $item->get_product();

				if ( ! $product ) {
					continue;
				}

				$line_total = floatval( $item->get_total() );
				$quantity   = intval( $item->get_quantity() );

				// Product tracking.
				$product_name = $product->get_name();
				if ( ! isset( $report_data['products'][ $product_id ] ) ) {
					$report_data['products'][ $product_id ] = array(
						'name'     => $product_name,
						'revenue'  => 0,
						'quantity' => 0,
					);
				}
				$report_data['products'][ $product_id ]['revenue'] += $line_total;
				$report_data['products'][ $product_id ]['quantity'] += $quantity;

				$report_data['total_revenue'] += $line_total;

				// Category tracking.
				$terms = wp_get_post_terms( $product_id, 'product_cat' );
				if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
					foreach ( $terms as $term ) {
						if ( ! isset( $report_data['categories'][ $term->term_id ] ) ) {
							$report_data['categories'][ $term->term_id ] = array(
								'name'    => $term->name,
								'revenue' => 0,
							);
						}
						$report_data['categories'][ $term->term_id ]['revenue'] += $line_total;
					}
				}
			}
		}

		// Sort products by revenue (descending).
		uasort(
			$report_data['products'],
			function( $a, $b ) {
				return $b['revenue'] <=> $a['revenue'];
			}
		);

		// Sort categories by revenue (descending).
		uasort(
			$report_data['categories'],
			function( $a, $b ) {
				return $b['revenue'] <=> $a['revenue'];
			}
		);

		// Prepare chart data (top 10 products).
		$top_products = array_slice( $report_data['products'], 0, 10, true );
		foreach ( $top_products as $product_data ) {
			$report_data['labels'][] = $product_data['name'];
			$report_data['values'][] = round( $product_data['revenue'], 2 );
		}

		$report_data['total_revenue'] = round( $report_data['total_revenue'], 2 );

		return $report_data;
	}

	/**
	 * Get customers report.
	 *
	 * @since 1.0.0
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @param array  $statuses   Status filter.
	 * @return array Customers report data.
	 */
	public function get_customers_report( $start_date, $end_date, $statuses = array() ) {
		if ( empty( $statuses ) ) {
			$statuses = $this->valid_statuses;
		}

		$orders = $this->database->get_orders_by_date_range( $start_date, $end_date, $statuses );

		$report_data = array(
			'customers'         => array(),
			'new_customers'     => 0,
			'returning_customers' => 0,
			'total_customers'   => 0,
			'labels'            => array(),
			'values'            => array(),
		);

		// Get customer IDs and their first order dates.
		$customer_first_orders = $this->database->get_customer_first_orders( $start_date );

		foreach ( $orders as $order ) {
			$order_obj = wc_get_order( $order->ID );
			if ( ! $order_obj ) {
				continue;
			}

			$customer_id = $order_obj->get_customer_id();
			$email       = $order_obj->get_billing_email();

			if ( ! $customer_id && ! $email ) {
				continue;
			}

			$key = $customer_id ? $customer_id : $email;

			if ( ! isset( $report_data['customers'][ $key ] ) ) {
				$report_data['customers'][ $key ] = array(
					'id'       => $customer_id,
					'email'    => $email,
					'name'     => $order_obj->get_billing_first_name() . ' ' . $order_obj->get_billing_last_name(),
					'revenue'  => 0,
					'orders'   => 0,
					'is_new'   => false,
				);

				// Check if new customer (first order in date range or first order ever).
				$order_date = $order_obj->get_date_created()->date( 'Y-m-d' );
				if ( isset( $customer_first_orders[ $key ] ) ) {
					$first_order_date = $customer_first_orders[ $key ];
					if ( $order_date === $first_order_date || strtotime( $order_date ) <= strtotime( $first_order_date ) ) {
						$report_data['customers'][ $key ]['is_new'] = true;
						$report_data['new_customers']++;
					} else {
						$report_data['returning_customers']++;
					}
				} else {
					$report_data['customers'][ $key ]['is_new'] = true;
					$report_data['new_customers']++;
				}

				$report_data['total_customers']++;
			}

			$report_data['customers'][ $key ]['revenue'] += floatval( $order_obj->get_total() );
			$report_data['customers'][ $key ]['orders']++;
		}

		// Sort customers by revenue (descending).
		uasort(
			$report_data['customers'],
			function( $a, $b ) {
				return $b['revenue'] <=> $a['revenue'];
			}
		);

		// Prepare chart data (top 10 customers).
		$top_customers = array_slice( $report_data['customers'], 0, 10, true );
		foreach ( $top_customers as $customer_data ) {
			$report_data['labels'][] = $customer_data['name'] ?: $customer_data['email'];
			$report_data['values'][] = round( $customer_data['revenue'], 2 );
		}

		return $report_data;
	}

	/**
	 * Validate and set default dates if empty.
	 *
	 * @since 1.0.0
	 * @param string $start_date Start date.
	 * @param string $end_date   End date.
	 * @return array Validated dates.
	 */
	private function validate_dates( $start_date = '', $end_date = '' ) {
		// Default to last 30 days if not provided.
		if ( empty( $start_date ) ) {
			$start_date = gmdate( 'Y-m-d', strtotime( '-30 days' ) );
		}

		if ( empty( $end_date ) ) {
			$end_date = gmdate( 'Y-m-d' );
		}

		// Validate date format.
		$start_timestamp = strtotime( $start_date );
		$end_timestamp   = strtotime( $end_date );

		if ( false === $start_timestamp ) {
			$start_date = gmdate( 'Y-m-d', strtotime( '-30 days' ) );
		}

		if ( false === $end_timestamp ) {
			$end_date = gmdate( 'Y-m-d' );
		}

		// Ensure start date is before end date.
		if ( strtotime( $start_date ) > strtotime( $end_date ) ) {
			$temp       = $start_date;
			$start_date = $end_date;
			$end_date   = $temp;
		}

		return array(
			'start' => $start_date,
			'end'   => $end_date,
		);
	}

	/**
	 * Get status filter array.
	 *
	 * @since 1.0.0
	 * @param string $status Status filter string.
	 * @return array Status filter array.
	 */
	private function get_status_filter( $status = '' ) {
		if ( empty( $status ) || 'all' === $status ) {
			return array();
		}

		return array( 'wc-' . str_replace( 'wc-', '', $status ) );
	}
}

