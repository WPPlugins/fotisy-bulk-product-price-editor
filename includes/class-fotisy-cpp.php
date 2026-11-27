<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main Plugin Class
 */
class Fotisy_CPP {

    /**
     * Single instance of the class
     *
     * @var Fotisy_CPP|null
     */
    protected static $instance = null;

    /**
     * Main instance
     */
    public static function get_instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    public function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Load dependencies
     */
    private function load_dependencies() {
        require_once FOTISY_CPP_PATH . 'includes/class-fotisy-cpp-admin.php';
        require_once FOTISY_CPP_PATH . 'includes/class-fotisy-cpp-ajax.php';
    }

    /**
     * Hook into WordPress
     */
    private function init_hooks() {
        add_action('plugins_loaded', [$this, 'init_plugin'], 20);
        add_action('admin_notices', [$this, 'check_woocommerce_dependency']);
    }

    /**
     * Initialize plugin components after plugins are loaded
     */
    public function init_plugin() {
        if ($this->is_woocommerce_active()) {
            new Fotisy_CPP_Admin();
            new Fotisy_CPP_Ajax();
        }
    }

    /**
     * Check if WooCommerce is installed and active
     *
     * @return bool
     */
    public function is_woocommerce_active() {
        return class_exists('WooCommerce');
    }

    /**
     * WooCommerce missing admin notice
     */
    public function check_woocommerce_dependency() {
        if (!current_user_can('activate_plugins')) {
            return;
        }

        if (!$this->is_woocommerce_active()) {
            ?>
            <div class="notice notice-error is-dismissible">
                <p>
                    <?php
                    printf(
                        /* translators: %s: Plugin Name */
                        esc_html__('%s requires WooCommerce to be installed and active.', 'fotisy-bulk-product-price-editor'),
                        '<strong>' . esc_html__('Fotisy - Bulk Product Price Editor', 'fotisy-bulk-product-price-editor') . '</strong>'
                    );
                    ?>
                </p>
            </div>
            <?php
        }
    }
}
