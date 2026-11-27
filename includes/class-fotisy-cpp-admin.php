<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin handler class
 */
class Fotisy_CPP_Admin {

    /**
     * Page hook suffix
     *
     * @var string
     */
    private $page_hook = '';

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    /**
     * Register admin submenu page under WooCommerce
     */
    public function register_admin_menu() {
        $this->page_hook = add_submenu_page(
            'woocommerce',
            __('Bulk Price Editor', 'fotisy-bulk-product-price-editor'),
            __('Bulk Price Editor', 'fotisy-bulk-product-price-editor'),
            'manage_woocommerce',
            'fotisy-price-editor',
            [$this, 'render_admin_page']
        );
    }

    /**
     * Enqueue CSS & JS only on the plugin's admin page
     *
     * @param string $hook
     */
    public function enqueue_assets($hook) {
        if ($hook !== $this->page_hook) {
            return;
        }

        wp_enqueue_style(
            'fotisy-cpp-admin-style',
            FOTISY_CPP_URL . 'assets/css/admin.css',
            [],
            FOTISY_CPP_VERSION
        );

        wp_enqueue_script(
            'fotisy-cpp-admin-script',
            FOTISY_CPP_URL . 'assets/js/admin.js',
            ['jquery'],
            FOTISY_CPP_VERSION,
            true
        );

        wp_localize_script('fotisy-cpp-admin-script', 'fotisyCppData', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('fotisy_cpp_nonce'),
            'i18n'    => [
                'saving'                => __('Saving...', 'fotisy-bulk-product-price-editor'),
                'saved'                 => __('Saved!', 'fotisy-bulk-product-price-editor'),
                'updating'              => __('Updating...', 'fotisy-bulk-product-price-editor'),
                'update'                => __('Update', 'fotisy-bulk-product-price-editor'),
                'applyToAllVariations'  => __('Apply to all variations', 'fotisy-bulk-product-price-editor'),
                'error'                 => __('Error!', 'fotisy-bulk-product-price-editor'),
                'networkError'          => __('Connection error occurred. Please try again.', 'fotisy-bulk-product-price-editor'),
                'enterValidPrice'       => __('Please enter a valid price.', 'fotisy-bulk-product-price-editor'),
                'confirmBulkUpdate'     => __('Are you sure you want to apply this regular price to ALL variations of this product?', 'fotisy-bulk-product-price-editor'),
                'confirmMassBulk'       => __('Are you sure you want to execute this bulk price update? This will modify the prices of the selected items.', 'fotisy-bulk-product-price-editor'),
                'selectCategoryWarning' => __('Please select a category.', 'fotisy-bulk-product-price-editor'),
                'selectProductsWarning' => __('Please select at least one product using the checkboxes.', 'fotisy-bulk-product-price-editor'),
                'selectVariationsWarning' => __('Please select at least one variation using the checkboxes.', 'fotisy-bulk-product-price-editor'),
                'enterAmountWarning'    => __('Please enter a valid amount or price.', 'fotisy-bulk-product-price-editor'),
                'enterSaleAmountWarning' => __('Please enter a valid sale price.', 'fotisy-bulk-product-price-editor'),
                /* translators: 1: start index, 2: end index, 3: total count */
                'processingBatch'       => __('Updating items %1$d to %2$d of %3$d...', 'fotisy-bulk-product-price-editor'),
                /* translators: %d: total count of updated items */
                'batchCompleted'        => __('Bulk price update completed! %d items updated.', 'fotisy-bulk-product-price-editor'),
                /* translators: %d: number of variations */
                'showVariations'        => __('Show variations (%d)', 'fotisy-bulk-product-price-editor'),
                /* translators: %d: number of variations */
                'hideVariations'        => __('Hide variations (%d)', 'fotisy-bulk-product-price-editor'),
            ],
        ]);
    }

    /**
     * Render the admin page
     */
    public function render_admin_page() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'fotisy-bulk-product-price-editor'));
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $search = isset($_GET['fotisy_search']) ? sanitize_text_field(wp_unslash($_GET['fotisy_search'])) : '';
        $page   = isset($_GET['fotisy_paged']) ? max(1, absint(wp_unslash($_GET['fotisy_paged']))) : 1;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $per_page = 20;
        $products = [];
        $total_pages = 1;

        if ($search !== '') {
            // Search by title/general query
            $found = wc_get_products([
                'status' => ['publish', 'private', 'draft', 'pending'],
                'type'   => ['simple', 'variable'],
                's'      => $search,
                'limit'  => 200,
                'return' => 'objects',
            ]);

            // Additional search by exact SKU (including variation SKUs)
            $sku_matches = wc_get_products([
                'status' => ['publish', 'private', 'draft', 'pending'],
                'sku'    => $search,
                'limit'  => 200,
                'return' => 'objects',
            ]);

            $all = [];

            foreach (array_merge($found, $sku_matches) as $product) {
                if (!$product) {
                    continue;
                }

                // If found product is variation, get parent product
                if ($product->is_type('variation')) {
                    $product = wc_get_product($product->get_parent_id());
                }

                if ($product && $product->is_type(['simple', 'variable'])) {
                    $all[$product->get_id()] = $product;
                }
            }

            $all = array_values($all);

            usort($all, function ($a, $b) {
                return strcasecmp($a->get_name(), $b->get_name());
            });

            $total_pages = max(1, (int) ceil(count($all) / $per_page));
            $products    = array_slice($all, ($page - 1) * $per_page, $per_page);

        } else {
            $result = wc_get_products([
                'status'   => ['publish', 'private', 'draft', 'pending'],
                'type'     => ['simple', 'variable'],
                'limit'    => $per_page,
                'page'     => $page,
                'paginate' => true,
                'orderby'  => 'title',
                'order'    => 'ASC',
                'return'   => 'objects',
            ]);

            $products    = $result->products;
            $total_pages = max(1, (int) $result->max_num_pages);
        }

        $base_url = admin_url('admin.php?page=fotisy-price-editor');

        // Fetch product categories for bulk filter
        $categories = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ]);

        include FOTISY_CPP_PATH . 'views/admin-page.php';
    }

    /**
     * Render product row helper
     *
     * @param WC_Product $product
     * @param bool       $is_variation
     * @return string
     */
    public static function render_product_row($product, $is_variation = false) {
        $product_id = $product->get_id();
        ob_start();
        ?>
        <tr data-row-id="<?php echo esc_attr($product_id); ?>">
            <td>
                <?php if ($is_variation): ?>
                    <input
                        type="checkbox"
                        class="fotisy-cpp-select-variation"
                        value="<?php echo esc_attr($product_id); ?>"
                    >
                <?php endif; ?>
            </td>
            <td>
                <?php echo esc_html($product->get_name()); ?>
            </td>

            <td>
                <?php echo esc_html($product->get_sku() ?: '-'); ?>
            </td>

            <td>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    class="fotisy-cpp-regular"
                    value="<?php echo esc_attr($product->get_regular_price()); ?>"
                    aria-label="<?php esc_attr_e('Regular Price', 'fotisy-bulk-product-price-editor'); ?>"
                >
            </td>

            <td>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    class="fotisy-cpp-sale"
                    value="<?php echo esc_attr($product->get_sale_price()); ?>"
                    placeholder="<?php esc_attr_e('No sale', 'fotisy-bulk-product-price-editor'); ?>"
                    aria-label="<?php esc_attr_e('Sale Price', 'fotisy-bulk-product-price-editor'); ?>"
                >
            </td>

            <td>
                <button
                    type="button"
                    class="button button-primary fotisy-cpp-save"
                    data-product="<?php echo esc_attr($product->get_id()); ?>"
                >
                    <?php esc_html_e('Update', 'fotisy-bulk-product-price-editor'); ?>
                </button>

                <span class="fotisy-cpp-status"></span>
            </td>
        </tr>
        <?php
        return ob_get_clean();
    }
}
