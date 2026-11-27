<?php
/**
 * Plugin Name:       Fotisy - Bulk Product Price Editor
 * Description:       Quickly update regular and sale prices for WooCommerce simple and variable products in bulk.
 * Version:           1.0.0
 * Author:            Fotisy
 * Author URI:        https://fotisy.com/
 * Text Domain:       fotisy-bulk-product-price-editor
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 5.0
 * WC tested up to:   9.0
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('FOTISY_CPP_VERSION', '1.0.0');
define('FOTISY_CPP_PATH', plugin_dir_path(__FILE__));
define('FOTISY_CPP_URL', plugin_dir_url(__FILE__));
define('FOTISY_CPP_BASENAME', plugin_basename(__FILE__));

// Require the main class file
require_once FOTISY_CPP_PATH . 'includes/class-fotisy-cpp.php';

/**
 * Declare High-Performance Order Storage (HPOS) compatibility for WooCommerce.
 */
add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

/**
 * Main instance of Fotisy_CPP.
 *
 * @return Fotisy_CPP
 */
function fotisy_cpp() {
    return Fotisy_CPP::get_instance();
}

// Initialize plugin
fotisy_cpp();
