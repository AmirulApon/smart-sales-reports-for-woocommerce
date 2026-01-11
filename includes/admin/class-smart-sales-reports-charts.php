<?php
/**
 * Charts Class
 *
 * Handles chart data preparation and rendering.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooSmart Reports Charts Class
 *
 * @since 1.0.0
 */
class Smart_Sales_Reports_Charts {

	/**
	 * Prepare chart data for Chart.js.
	 *
	 * @since 1.0.0
	 * @param array  $report_data Report data from core.
	 * @param string $chart_type  Chart type (line, bar, pie, area).
	 * @param string $report_type Report type.
	 * @return array Chart.js compatible data.
	 */
	public static function prepare_chart_data( $report_data, $chart_type = 'line', $report_type = 'sales' ) {
		$labels = isset( $report_data['labels'] ) ? $report_data['labels'] : array();
		$values = isset( $report_data['values'] ) ? $report_data['values'] : array();

		// For pie charts, limit data points for better visualization.
		if ( 'pie' === $chart_type && count( $labels ) > 10 ) {
			$labels = array_slice( $labels, 0, 10 );
			$values = array_slice( $values, 0, 10 );
		}

		// Determine colors based on chart type and report type.
		$colors = self::get_chart_colors( $chart_type, $report_type, count( $labels ) );

		$chart_config = array(
			'type'    => $chart_type,
			'data'    => array(
				'labels'   => $labels,
				'datasets' => array(
					array(
						'label'           => self::get_chart_label( $report_type ),
						'data'            => $values,
						'backgroundColor' => $colors['background'],
						'borderColor'     => $colors['border'],
						'borderWidth'     => 2,
					),
				),
			),
			'options' => self::get_chart_options( $chart_type, $report_type ),
		);

		return $chart_config;
	}

	/**
	 * Get chart colors based on type and report type.
	 *
	 * @since 1.0.0
	 * @param string $chart_type  Chart type.
	 * @param string $report_type Report type.
	 * @param int    $count       Number of data points.
	 * @return array Color arrays.
	 */
	private static function get_chart_colors( $chart_type, $report_type, $count = 1 ) {
		// Color palettes for different report types.
		$palettes = array(
			'sales'    => array( '#3498db', '#2ecc71', '#9b59b6', '#e74c3c', '#f39c12' ),
			'orders'   => array( '#3498db', '#9b59b6', '#e67e22', '#1abc9c', '#34495e' ),
			'products' => array( '#2ecc71', '#3498db', '#f39c12', '#e74c3c', '#9b59b6' ),
			'customers' => array( '#3498db', '#2ecc71', '#e67e22', '#9b59b6', '#1abc9c' ),
		);

		$palette = isset( $palettes[ $report_type ] ) ? $palettes[ $report_type ] : $palettes['sales'];

		// For pie charts, generate multiple colors.
		if ( 'pie' === $chart_type ) {
			$background = array();
			$border     = array();
			for ( $i = 0; $i < $count; $i++ ) {
				$color_index = $i % count( $palette );
				$color       = $palette[ $color_index ];
				$background[] = self::hex_to_rgba( $color, 0.8 );
				$border[]     = $color;
			}
			return array(
				'background' => $background,
				'border'     => $border,
			);
		}

		// For line, bar, and area charts, use single color with gradient.
		$primary_color = $palette[0];
		return array(
			'background' => self::hex_to_rgba( $primary_color, 0.2 ),
			'border'     => $primary_color,
		);
	}

	/**
	 * Convert hex color to RGBA.
	 *
	 * @since 1.0.0
	 * @param string $hex   Hex color.
	 * @param float  $alpha Alpha value (0-1).
	 * @return string RGBA color.
	 */
	private static function hex_to_rgba( $hex, $alpha = 1 ) {
		$hex = str_replace( '#', '', $hex );
		$r   = hexdec( substr( $hex, 0, 2 ) );
		$g   = hexdec( substr( $hex, 2, 2 ) );
		$b   = hexdec( substr( $hex, 4, 2 ) );
		return "rgba($r, $g, $b, $alpha)";
	}

	/**
	 * Get chart label based on report type.
	 *
	 * @since 1.0.0
	 * @param string $report_type Report type.
	 * @return string Chart label.
	 */
	private static function get_chart_label( $report_type ) {
		$labels = array(
			'sales'    => __( 'Net Sales', 'smart-sales-reports-for-woocommerce' ),
			'orders'   => __( 'Orders', 'smart-sales-reports-for-woocommerce' ),
			'products' => __( 'Revenue', 'smart-sales-reports-for-woocommerce' ),
			'customers' => __( 'Customer Revenue', 'smart-sales-reports-for-woocommerce' ),
		);

		return isset( $labels[ $report_type ] ) ? $labels[ $report_type ] : __( 'Data', 'smart-sales-reports-for-woocommerce' );
	}

	/**
	 * Get Chart.js options based on chart type.
	 *
	 * @since 1.0.0
	 * @param string $chart_type  Chart type.
	 * @param string $report_type Report type.
	 * @return array Chart.js options.
	 */
	private static function get_chart_options( $chart_type, $report_type ) {
		$options = array(
			'responsive'          => true,
			'maintainAspectRatio' => true,
			'plugins'             => array(
				'legend' => array(
					'display' => 'pie' !== $chart_type, // Hide legend for line/bar/area, show for pie.
					'position' => 'top',
				),
				'tooltip' => array(
					'enabled' => true,
					'callbacks' => array(
						'label' => 'function(context) { return context.dataset.label + ": " + new Intl.NumberFormat("en-US", { style: "currency", currency: "' . get_woocommerce_currency() . '" }).format(context.parsed.y || context.parsed); }',
					),
				),
			),
			'scales' => array(),
		);

		// Add scales for non-pie charts.
		if ( 'pie' !== $chart_type && 'doughnut' !== $chart_type ) {
			$options['scales'] = array(
				'y' => array(
					'beginAtZero' => true,
					'ticks'       => array(
						'callback' => 'function(value) { return new Intl.NumberFormat("en-US", { style: "currency", currency: "' . get_woocommerce_currency() . '", minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(value); }',
					),
				),
				'x' => array(
					'ticks' => array(
						'maxRotation' => 45,
						'minRotation' => 0,
					),
				),
			);
		}

		// Area chart specific options.
		if ( 'area' === $chart_type || 'line' === $chart_type ) {
			$options['elements'] = array(
				'line' => array(
					'tension' => 0.4, // Smooth curves.
				),
			);
		}

		// Fill area for area charts.
		if ( 'area' === $chart_type ) {
			$options['plugins']['fill'] = true;
		}

		return $options;
	}
}

