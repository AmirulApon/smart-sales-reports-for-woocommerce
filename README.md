# Smart Sales Reports for WooCommerce

Author URI: https://profiles.wordpress.org/dreamscarnival/ 
Plugin URI: https://wordpress.org/plugins/smart-sales-reports-for-woocommerce/
Author: Dream Carnival
Contributors: dreamscarnival
Tags: coming soon, maintenance mode, under construction, Landing Page, Maintenance
Tested up to: 6.9
Stable tag: 1.0.0
Requires PHP: 7.4
Requires at least:** 6.3
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
A powerful yet easy-to-use reporting plugin that helps store owners generate accurate, banking-grade sales reports from their WooCommerce stores.

## Description

Smart Sales Reports for WooCommerce provides clear tables, visual charts (bar, line, pie, area), and exportable reports designed for business owners, accountants, and managers who need reliable financial insights.

The plugin focuses on **accuracy, performance, and clarity**, ensuring sales data matches real-world accounting expectations.

## Key Features

### 1. Accurate Sales Reporting (Banking-Style)

- **Gross Sales** - Total sales before refunds
- **Net Sales** - Sales after refunds
- **Taxes Collected** - Total tax revenue
- **Shipping Income** - Shipping charges collected
- **Discounts Applied** - Total discount amounts
- **Refund Totals** - Total refunded amounts
- **Payment Method Breakdown** - Revenue by payment gateway

Reports are generated based on **order status logic**, similar to banking and accounting systems.

### 2. Flexible Report Types

#### Sales Reports (Optional)
- Daily, weekly, monthly, yearly sales
- Custom date range
- Comparison reports

#### Order Reports (Optional)
- Orders by status (completed, processing, refunded, failed)
- Orders by payment gateway
- Orders by country/state

#### Product Reports (Optional)
- Top-selling products
- Category-wise sales
- Product revenue contribution

#### Customer Reports (Optional)
- New vs returning customers
- Customer lifetime value
- Top customers by revenue

### 3. Charts & Visual Reports (Optional)

- **Line Charts** – Sales trends over time
- **Bar Charts** – Product, category, or order comparisons
- **Pie Charts** – Revenue distribution (payment methods, categories, tax)
- **Area Charts** – Growth visualization

Charts can be disabled in settings for improved performance.

### 4. Data Tables

- Clean, sortable tables
- Pagination for large datasets
- Column customization
- Search and filter support

### 5. Export & Downloads (Optional)

- Export reports as **CSV**
- Excel-compatible format
- One-click export
- Accurate totals included

Ideal for accountants and tax reporting.

## Flexible Features

**All features are optional and can be enabled/disabled in the Settings tab:**

- Enable/disable Sales Reports
- Enable/disable Order Reports
- Enable/disable Product Reports
- Enable/disable Customer Reports
- Enable/disable Charts (improves performance if disabled)
- Enable/disable CSV Export
- Configure default chart type
- Configure default date range
- Set orders per page

**If you don't use a feature, simply disable it in Settings!**

## Requirements

- WordPress 6.0 or higher
- WooCommerce 7.0 or higher
- PHP 7.4 or higher

## Installation

1. Upload the `smart-sales-reports-for-woocommerce` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to **WooCommerce → Smart Sales Reports**
4. Configure your settings in the **Settings** tab
5. Start generating reports!

## Usage

1. Navigate to **WooCommerce → Smart Sales Reports**
2. Select a report type tab (Sales, Orders, Products, Customers)
3. Choose your date range (preset or custom)
4. Select order status filter (optional)
5. Choose chart type (if charts are enabled)
6. Click **Apply Filters**
7. View metrics, charts, and data tables
8. Export to CSV if needed (if export is enabled)

## Settings Configuration

### Feature Toggles

All report types can be individually enabled or disabled:
- **Sales Reports** - Show/hide the Sales Reports tab
- **Order Reports** - Show/hide the Order Reports tab
- **Product Reports** - Show/hide the Product Reports tab
- **Customer Reports** - Show/hide the Customer Reports tab
- **Charts** - Enable/disable visual chart rendering (disable for better performance)
- **Export** - Show/hide the CSV export button

### Default Settings

- **Default Chart Type** - Choose the default chart type (Line, Bar, Pie, Area)
- **Default Date Range** - Set the default date range when the page loads
- **Orders Per Page** - Number of orders to display per page in order reports

## How It Works (Technical Overview)

### Data Source

Smart Sales Reports uses:
- `wp_posts` (orders)
- `wp_postmeta` (order meta)
- `wp_woocommerce_order_items`
- `wp_woocommerce_order_itemmeta`

### Accuracy Logic

- Counts only valid financial order statuses (completed, processing, on-hold)
- Deducts refunds correctly
- Separates tax, shipping, and discounts
- Matches WooCommerce order totals

This approach ensures **bank-level accuracy**.

## Performance & Optimization

- Optimized SQL queries with proper indexing
- Object caching for frequently accessed data
- Lazy loading for charts
- Date-based query limits
- Works smoothly even on stores with thousands of orders

## Security

- Nonce verification on all AJAX requests
- Capability checks (`manage_woocommerce` required)
- Sanitized inputs and outputs
- Secure exports

## Support

Community support via WordPress.org forums.

## Changelog

### 1.0.0
- Initial release
- Sales, Orders, Products, and Customers reports
- Chart visualizations (Line, Bar, Pie, Area)
- CSV export functionality
- Flexible feature toggles
- Settings page with customization options

## License

GPLv2 or later

## Credits

Built with ❤️ for WooCommerce store owners who need accurate, reliable financial reporting.

---

**Smart Sales Reports for WooCommerce** is built to give store owners **confidence in their numbers**, just like a banking or accounting system. Every chart, table, and export is designed to reflect real sales data accurately and transparently.

