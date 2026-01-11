/**
 * Smart Sales Reports Admin JavaScript
 *
 * Handles report interactions, chart rendering, and AJAX requests.
 *
 * @package Smart_Sales_Reports
 * @since 1.0.0
 */

(function($) {
	'use strict';

	/**
	 * Smart Sales Reports Admin Object
	 */
	const SmartSalesReports = {
		chart: null,
		currentReportType: 'sales',
		currentFilters: {},

		/**
		 * Initialize
		 */
		init: function() {
			this.bindEvents();
			this.loadInitialReport();
		},

		/**
		 * Bind event handlers
		 */
		bindEvents: function() {
			const self = this;

			// Apply filters button
			$(document).on('click', '#smart-sales-reports-apply-filters', function(e) {
				e.preventDefault();
				self.applyFilters();
			});

			// Export CSV button
			$(document).on('click', '#smart-sales-reports-export-csv', function(e) {
				e.preventDefault();
				self.exportCSV();
			});

			// Date range preset change
			$(document).on('change', '#date-range-preset', function() {
				const preset = $(this).val();
				if (preset === 'custom') {
					$('.custom-date-range').show();
				} else {
					$('.custom-date-range').hide();
					self.setDateRangeFromPreset(preset);
				}
			});

			// Tab change - update report type when navigating
			$(document).on('click', '.nav-tab', function(e) {
				const $tab = $(this);
				const tab = $tab.attr('data-tab') || $tab.attr('href')?.split('tab=')[1]?.split('&')[0];
				
				if (tab && tab !== 'settings') {
					self.currentReportType = tab;
					// Don't prevent default - let page reload, then init will handle it
				}
			});
		},

		/**
		 * Load initial report data
		 */
		loadInitialReport: function() {
			// Get current tab from URL or active nav-tab
			const urlParams = new URLSearchParams(window.location.search);
			let tab = urlParams.get('tab');
			
			// Fallback to active nav-tab if not in URL
			if (!tab) {
				const $activeTab = $('.nav-tab-active');
				if ($activeTab.length) {
					tab = $activeTab.attr('data-tab') || $activeTab.attr('href')?.split('tab=')[1]?.split('&')[0];
				}
			}
			
			// Default to sales if still no tab found or if settings tab
			if (!tab || tab === 'settings') {
				// If settings, don't load report
				if (tab === 'settings') {
					return;
				}
				tab = 'sales';
			}
			
			// Set current report type
			this.currentReportType = tab;
			
			// Load report data for this tab
			this.applyFilters();
		},

		/**
		 * Apply filters and load report
		 */
		applyFilters: function() {
			const self = this;
			
			// Get filter values
			const filters = {
				report_type: this.currentReportType,
				date_range: $('#date-range-preset').val() || 'last_30_days',
				start_date: $('#start-date').val() || '',
				end_date: $('#end-date').val() || '',
				status: $('#order-status').val() || 'all',
				chart_type: $('#chart-type').val() || 'line'
			};

			// Calculate dates if preset is used
			if (filters.date_range !== 'custom') {
				const dates = this.getDatesFromPreset(filters.date_range);
				filters.start_date = dates.start;
				filters.end_date = dates.end;
			}

			this.currentFilters = filters;

			// Show loading state
			this.showLoading();

			// Make AJAX request
			$.ajax({
				url: smartSalesReports.ajaxUrl,
				type: 'POST',
				data: {
					action: 'smart_sales_reports_get_data',
					nonce: smartSalesReports.nonce,
					report_type: filters.report_type,
					start_date: filters.start_date,
					end_date: filters.end_date,
					status: filters.status,
					chart_type: filters.chart_type
				},
				success: function(response) {
					if (response.success && response.data) {
						self.renderReport(response.data, filters);
					} else {
						self.showError(response.data?.message || smartSalesReports.strings.error);
					}
				},
				error: function() {
					self.showError(smartSalesReports.strings.error);
				}
			});
		},

		/**
		 * Render report data
		 */
		renderReport: function(data, filters) {
			this.renderMetrics(data);
			
			if (smartSalesReports.chartsEnabled && filters.chart_type) {
				this.renderChart(data, filters.chart_type);
			}
			
			this.renderTable(data, filters.report_type);
		},

		/**
		 * Render metrics summary cards
		 */
		renderMetrics: function(data) {
			const $metrics = $('#smart-sales-reports-metrics');
			let html = '<div class="smart-sales-metrics-grid">';

			// Sales metrics
			if (data.gross_sales !== undefined) {
				html += '<div class="metric-card">';
				html += '<h3>' + this.formatCurrency(data.gross_sales) + '</h3>';
				html += '<p>' + smartSalesReports.strings.grossSales || 'Gross Sales' + '</p>';
				html += '</div>';

				html += '<div class="metric-card">';
				html += '<h3>' + this.formatCurrency(data.net_sales) + '</h3>';
				html += '<p>' + (smartSalesReports.strings.netSales || 'Net Sales') + '</p>';
				html += '</div>';

				html += '<div class="metric-card">';
				html += '<h3>' + this.formatCurrency(data.taxes) + '</h3>';
				html += '<p>' + (smartSalesReports.strings.taxes || 'Taxes') + '</p>';
				html += '</div>';

				html += '<div class="metric-card">';
				html += '<h3>' + this.formatCurrency(data.shipping) + '</h3>';
				html += '<p>' + (smartSalesReports.strings.shipping || 'Shipping') + '</p>';
				html += '</div>';

				html += '<div class="metric-card">';
				html += '<h3>' + this.formatCurrency(data.discounts) + '</h3>';
				html += '<p>' + (smartSalesReports.strings.discounts || 'Discounts') + '</p>';
				html += '</div>';

				html += '<div class="metric-card">';
				html += '<h3>' + data.total_orders + '</h3>';
				html += '<p>' + (smartSalesReports.strings.totalOrders || 'Total Orders') + '</p>';
				html += '</div>';
			}
			// Orders metrics
			else if (data.total_orders !== undefined) {
				html += '<div class="metric-card">';
				html += '<h3>' + data.total_orders + '</h3>';
				html += '<p>' + (smartSalesReports.strings.totalOrders || 'Total Orders') + '</p>';
				html += '</div>';
			}
			// Products metrics
			else if (data.total_revenue !== undefined) {
				html += '<div class="metric-card">';
				html += '<h3>' + this.formatCurrency(data.total_revenue) + '</h3>';
				html += '<p>' + (smartSalesReports.strings.totalRevenue || 'Total Revenue') + '</p>';
				html += '</div>';
			}
			// Customers metrics
			else if (data.total_customers !== undefined) {
				html += '<div class="metric-card">';
				html += '<h3>' + data.total_customers + '</h3>';
				html += '<p>' + (smartSalesReports.strings.totalCustomers || 'Total Customers') + '</p>';
				html += '</div>';

				html += '<div class="metric-card">';
				html += '<h3>' + data.new_customers + '</h3>';
				html += '<p>' + (smartSalesReports.strings.newCustomers || 'New Customers') + '</p>';
				html += '</div>';

				html += '<div class="metric-card">';
				html += '<h3>' + data.returning_customers + '</h3>';
				html += '<p>' + (smartSalesReports.strings.returningCustomers || 'Returning Customers') + '</p>';
				html += '</div>';
			}

			html += '</div>';
			$metrics.html(html);
		},

		/**
		 * Render chart using Chart.js
		 */
		renderChart: function(data, chartType) {
			if (typeof Chart === 'undefined') {
				console.warn('Chart.js is not loaded');
				return;
			}

			const ctx = document.getElementById('smart-sales-reports-chart');
			if (!ctx) {
				return;
			}

			// Destroy existing chart
			if (this.chart) {
				this.chart.destroy();
			}

			// Prepare chart data
			const labels = data.labels || [];
			const values = data.values || [];

			if (labels.length === 0 || values.length === 0) {
				$('#smart-sales-reports-chart-container').html('<p>' + smartSalesReports.strings.noData + '</p>');
				return;
			}

			// Chart configuration
			const config = {
				type: chartType,
				data: {
					labels: labels,
					datasets: [{
						label: this.getChartLabel(),
						data: values,
						backgroundColor: this.getChartColors(chartType, 'background'),
						borderColor: this.getChartColors(chartType, 'border'),
						borderWidth: 2
					}]
				},
				options: {
					responsive: true,
					maintainAspectRatio: true,
					plugins: {
						legend: {
							display: chartType === 'pie',
							position: 'top'
						},
						tooltip: {
							callbacks: {
								label: function(context) {
									let label = context.dataset.label || '';
									if (label) {
										label += ': ';
									}
									label += new Intl.NumberFormat('en-US', {
										style: 'currency',
										currency: 'USD'
									}).format(context.parsed.y || context.parsed);
									return label;
								}
							}
						}
					}
				}
			};

			// Add scales for non-pie charts
			if (chartType !== 'pie' && chartType !== 'doughnut') {
				config.options.scales = {
					y: {
						beginAtZero: true,
						ticks: {
							callback: function(value) {
								return new Intl.NumberFormat('en-US', {
									style: 'currency',
									currency: 'USD',
									minimumFractionDigits: 0,
									maximumFractionDigits: 0
								}).format(value);
							}
						}
					},
					x: {
						ticks: {
							maxRotation: 45,
							minRotation: 0
						}
					}
				};
			}

			// Create chart
			this.chart = new Chart(ctx, config);
		},

		/**
		 * Render data table
		 */
		renderTable: function(data, reportType) {
			const $table = $('#smart-sales-reports-table-container');
			let html = '<table class="wp-list-table widefat fixed striped">';
			html += '<thead><tr>';

			// Table headers based on report type
			if (reportType === 'sales') {
				if (data.daily_breakdown && Object.keys(data.daily_breakdown).length > 0) {
					html += '<th>Date</th><th>Gross Sales</th><th>Net Sales</th><th>Taxes</th><th>Shipping</th><th>Discounts</th><th>Orders</th>';
					html += '</tr></thead><tbody>';
					
					for (const [date, dayData] of Object.entries(data.daily_breakdown)) {
						html += '<tr>';
						html += '<td>' + date + '</td>';
						html += '<td>' + this.formatCurrency(dayData.gross_sales) + '</td>';
						html += '<td>' + this.formatCurrency(dayData.net_sales) + '</td>';
						html += '<td>' + this.formatCurrency(dayData.taxes) + '</td>';
						html += '<td>' + this.formatCurrency(dayData.shipping) + '</td>';
						html += '<td>' + this.formatCurrency(dayData.discounts) + '</td>';
						html += '<td>' + dayData.orders + '</td>';
						html += '</tr>';
					}
				} else {
					html += '<tr><td colspan="7">' + smartSalesReports.strings.noData + '</td></tr>';
				}
			} else if (reportType === 'products') {
				if (data.products && Object.keys(data.products).length > 0) {
					html += '<th>Product</th><th>Revenue</th><th>Quantity</th>';
					html += '</tr></thead><tbody>';
					
					let count = 0;
					// Convert object to array and iterate
					const productsArray = Object.values(data.products);
					for (const productData of productsArray) {
						if (count >= 50) break; // Limit to top 50
						html += '<tr>';
						html += '<td>' + (productData.name || 'N/A') + '</td>';
						html += '<td>' + this.formatCurrency(productData.revenue || 0) + '</td>';
						html += '<td>' + (productData.quantity || 0) + '</td>';
						html += '</tr>';
						count++;
					}
				} else {
					html += '<tr><td colspan="3">' + smartSalesReports.strings.noData + '</td></tr>';
				}
			} else if (reportType === 'orders') {
				if (data.by_status && Object.keys(data.by_status).length > 0) {
					html += '<th>Status</th><th>Count</th>';
					html += '</tr></thead><tbody>';
					
					for (const [status, count] of Object.entries(data.by_status)) {
						html += '<tr>';
						html += '<td>' + status.replace('wc-', '') + '</td>';
						html += '<td>' + count + '</td>';
						html += '</tr>';
					}
				} else {
					html += '<tr><td colspan="2">' + smartSalesReports.strings.noData + '</td></tr>';
				}
			} else if (reportType === 'customers') {
				if (data.customers && Object.keys(data.customers).length > 0) {
					html += '<th>Customer Name</th><th>Email</th><th>Revenue</th><th>Orders</th><th>Type</th>';
					html += '</tr></thead><tbody>';
					
					let count = 0;
					// Convert object to array and iterate
					const customersArray = Object.values(data.customers);
					for (const customerData of customersArray) {
						if (count >= 50) break; // Limit to top 50
						html += '<tr>';
						html += '<td>' + (customerData.name || 'N/A') + '</td>';
						html += '<td>' + (customerData.email || 'N/A') + '</td>';
						html += '<td>' + this.formatCurrency(customerData.revenue || 0) + '</td>';
						html += '<td>' + (customerData.orders || 0) + '</td>';
						html += '<td>' + (customerData.is_new ? 'New' : 'Returning') + '</td>';
						html += '</tr>';
						count++;
					}
				} else {
					html += '<tr><td colspan="5">' + smartSalesReports.strings.noData + '</td></tr>';
				}
			}

			html += '</tbody></table>';
			$table.html(html);
		},

		/**
		 * Export CSV
		 */
		exportCSV: function() {
			const form = $('<form>', {
				method: 'POST',
				action: smartSalesReports.ajaxUrl
			});

			form.append($('<input>', {
				type: 'hidden',
				name: 'action',
				value: 'smart_sales_reports_export_csv'
			}));

			form.append($('<input>', {
				type: 'hidden',
				name: 'nonce',
				value: smartSalesReports.nonce
			}));

			form.append($('<input>', {
				type: 'hidden',
				name: 'report_type',
				value: this.currentFilters.report_type || this.currentReportType
			}));

			form.append($('<input>', {
				type: 'hidden',
				name: 'start_date',
				value: this.currentFilters.start_date || ''
			}));

			form.append($('<input>', {
				type: 'hidden',
				name: 'end_date',
				value: this.currentFilters.end_date || ''
			}));

			form.append($('<input>', {
				type: 'hidden',
				name: 'status',
				value: this.currentFilters.status || 'all'
			}));

			$('body').append(form);
			form.submit();
			form.remove();
		},

		/**
		 * Get dates from preset
		 */
		getDatesFromPreset: function(preset) {
			const today = new Date();
			let start, end;

			switch(preset) {
				case 'today':
					start = end = this.formatDate(today);
					break;
				case 'yesterday':
					const yesterday = new Date(today);
					yesterday.setDate(yesterday.getDate() - 1);
					start = end = this.formatDate(yesterday);
					break;
				case 'last_7_days':
					start = this.formatDate(new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000));
					end = this.formatDate(today);
					break;
				case 'last_30_days':
					start = this.formatDate(new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000));
					end = this.formatDate(today);
					break;
				case 'this_month':
					start = this.formatDate(new Date(today.getFullYear(), today.getMonth(), 1));
					end = this.formatDate(today);
					break;
				case 'last_month':
					const firstDayLastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
					const lastDayLastMonth = new Date(today.getFullYear(), today.getMonth(), 0);
					start = this.formatDate(firstDayLastMonth);
					end = this.formatDate(lastDayLastMonth);
					break;
				case 'this_year':
					start = this.formatDate(new Date(today.getFullYear(), 0, 1));
					end = this.formatDate(today);
					break;
				default:
					start = this.formatDate(new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000));
					end = this.formatDate(today);
			}

			return { start, end };
		},

		/**
		 * Set date range from preset
		 */
		setDateRangeFromPreset: function(preset) {
			const dates = this.getDatesFromPreset(preset);
			$('#start-date').val(dates.start);
			$('#end-date').val(dates.end);
		},

		/**
		 * Format date as YYYY-MM-DD
		 */
		formatDate: function(date) {
			const year = date.getFullYear();
			const month = String(date.getMonth() + 1).padStart(2, '0');
			const day = String(date.getDate()).padStart(2, '0');
			return `${year}-${month}-${day}`;
		},

		/**
		 * Format currency
		 */
		formatCurrency: function(amount) {
			return new Intl.NumberFormat('en-US', {
				style: 'currency',
				currency: 'USD'
			}).format(amount || 0);
		},

		/**
		 * Get chart colors
		 */
		getChartColors: function(chartType, type) {
			if (chartType === 'pie') {
				const colors = ['#3498db', '#2ecc71', '#9b59b6', '#e74c3c', '#f39c12', '#1abc9c', '#34495e', '#e67e22'];
				return type === 'background' ? colors : colors.map(c => c);
			} else {
				return type === 'background' ? 'rgba(52, 152, 219, 0.2)' : '#3498db';
			}
		},

		/**
		 * Get chart label
		 */
		getChartLabel: function() {
			const labels = {
				'sales': 'Net Sales',
				'orders': 'Orders',
				'products': 'Revenue',
				'customers': 'Customer Revenue'
			};
			return labels[this.currentReportType] || 'Data';
		},

		/**
		 * Show loading state
		 */
		showLoading: function() {
			$('#smart-sales-reports-metrics, #smart-sales-reports-chart-container, #smart-sales-reports-table-container')
				.html('<p class="loading-message">' + smartSalesReports.strings.loading + '</p>');
		},

		/**
		 * Show error message
		 */
		showError: function(message) {
			$('#smart-sales-reports-metrics, #smart-sales-reports-chart-container, #smart-sales-reports-table-container')
				.html('<p class="error-message">' + message + '</p>');
		}
	};

	// Initialize on document ready
	$(document).ready(function() {
		SmartSalesReports.init();
	});

})(jQuery);

