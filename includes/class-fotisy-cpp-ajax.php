<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AJAX handler class
 */
class Fotisy_CPP_Ajax {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_fotisy_cpp_save_price', [$this, 'save_price']);
        add_action('wp_ajax_fotisy_cpp_bulk_price', [$this, 'bulk_price']);
        add_action('wp_ajax_fotisy_cpp_get_bulk_targets', [$this, 'get_bulk_targets']);
        add_action('wp_ajax_fotisy_cpp_process_batch_price', [$this, 'process_batch_price']);
    }

    /**
     * Security check for AJAX requests
     */
    private function verify_request($product_id) {
        check_ajax_referer('fotisy_cpp_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error([
                'message' => __('You do not have permission to perform this action.', 'fotisy-bulk-product-price-editor'),
            ], 403);
        }

        $product = wc_get_product($product_id);

        if (!$product || !current_user_can('edit_post', $product_id)) {
            wp_send_json_error([
                'message' => __('Product not found or you do not have permission to edit it.', 'fotisy-bulk-product-price-editor'),
            ], 404);
        }

        return $product;
    }

    /**
     * Verify general user permissions
     */
    private function check_permissions() {
        check_ajax_referer('fotisy_cpp_nonce', 'nonce');

        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error([
                'message' => __('You do not have permission to perform this action.', 'fotisy-bulk-product-price-editor'),
            ], 403);
        }
    }

    /**
     * Save single product or variation price
     */
    public function save_price() {
        check_ajax_referer('fotisy_cpp_nonce', 'nonce');

        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $product    = $this->verify_request($product_id);

        if ($product->is_type('variable')) {
            wp_send_json_error([
                'message' => __('Please select a specific variation to update its price.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        $raw_regular = isset($_POST['regular_price']) ? sanitize_text_field(wp_unslash($_POST['regular_price'])) : '';
        $raw_sale    = isset($_POST['sale_price']) ? sanitize_text_field(wp_unslash($_POST['sale_price'])) : '';

        $regular = $raw_regular !== '' ? wc_format_decimal($raw_regular) : '';
        $sale    = $raw_sale !== '' ? wc_format_decimal($raw_sale) : '';

        if ($regular === '' || !is_numeric($regular) || (float) $regular < 0) {
            wp_send_json_error([
                'message' => __('Please enter a valid regular price.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        if ($sale !== '' && (
            !is_numeric($sale) ||
            (float) $sale < 0 ||
            (float) $sale >= (float) $regular
        )) {
            wp_send_json_error([
                'message' => __('Sale price must be lower than the regular price.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        $product->set_regular_price($regular);
        $product->set_sale_price($sale);
        $product->set_price($sale !== '' ? $sale : $regular);
        $product->save();

        wc_delete_product_transients($product_id);

        if ($product->is_type('variation')) {
            WC_Product_Variable::sync($product->get_parent_id());
            wc_delete_product_transients($product->get_parent_id());
        }

        wp_send_json_success([
            'message' => __('Price saved successfully.', 'fotisy-bulk-product-price-editor'),
        ]);
    }

    /**
     * Bulk update regular prices across all variations of a single variable product
     */
    public function bulk_price() {
        check_ajax_referer('fotisy_cpp_nonce', 'nonce');

        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $product    = $this->verify_request($product_id);

        if (!$product->is_type('variable')) {
            wp_send_json_error([
                'message' => __('This product is not a variable product.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        $raw_regular = isset($_POST['regular_price']) ? sanitize_text_field(wp_unslash($_POST['regular_price'])) : '';
        $regular     = $raw_regular !== '' ? wc_format_decimal($raw_regular) : '';

        if ($regular === '' || !is_numeric($regular) || (float) $regular < 0) {
            wp_send_json_error([
                'message' => __('Please enter a valid price.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        $variation_ids = $product->get_children();

        if (empty($variation_ids)) {
            wp_send_json_error([
                'message' => __('This product has no variations.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        $updated = 0;

        foreach ($variation_ids as $variation_id) {
            if (!current_user_can('edit_post', $variation_id)) {
                continue;
            }

            $variation = wc_get_product($variation_id);

            if (!$variation || !$variation->is_type('variation')) {
                continue;
            }

            $variation->set_regular_price($regular);
            $var_sale = $variation->get_sale_price();
            if ($var_sale !== '' && (float) $var_sale >= (float) $regular) {
                $variation->set_sale_price('');
                $var_sale = '';
            }
            $variation->set_price($var_sale !== '' ? $var_sale : $regular);
            $variation->save();

            $updated++;
        }

        // Sync parent variable product
        WC_Product_Variable::sync($product_id);
        wc_delete_product_transients($product_id);

        wp_send_json_success([
            'message' => sprintf(
                /* translators: %d: Number of updated variations */
                __('Successfully updated %d variation(s).', 'fotisy-bulk-product-price-editor'),
                $updated
            ),
        ]);
    }

    /**
     * Resolve target product and variation IDs based on selected scope
     */
    public function get_bulk_targets() {
        check_ajax_referer('fotisy_cpp_nonce', 'nonce');
        $this->check_permissions();

        $scope         = isset($_POST['scope']) ? sanitize_text_field(wp_unslash($_POST['scope'])) : '';
        $category_id   = isset($_POST['category_id']) ? absint(wp_unslash($_POST['category_id'])) : 0;
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below via map absint
        $raw_pids      = isset($_POST['product_ids']) && is_array($_POST['product_ids']) ? wp_unslash($_POST['product_ids']) : [];
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below via map absint
        $raw_vids      = isset($_POST['variation_ids']) && is_array($_POST['variation_ids']) ? wp_unslash($_POST['variation_ids']) : [];
        $product_ids   = array_map('absint', (array) $raw_pids);
        $variation_ids = array_map('absint', (array) $raw_vids);

        $target_ids = [];

        if ($scope === 'all') {
            // All products in store: simple products + all variation IDs
            $simple_ids = wc_get_products([
                'status' => ['publish', 'private', 'draft', 'pending'],
                'type'   => 'simple',
                'limit'  => -1,
                'return' => 'ids',
            ]);

            $variable_ids = wc_get_products([
                'status' => ['publish', 'private', 'draft', 'pending'],
                'type'   => 'variable',
                'limit'  => -1,
                'return' => 'ids',
            ]);

            $var_child_ids = [];
            foreach ($variable_ids as $var_id) {
                $var_product = wc_get_product($var_id);
                if ($var_product && $var_product->is_type('variable')) {
                    $var_child_ids = array_merge($var_child_ids, $var_product->get_children());
                }
            }

            $target_ids = array_unique(array_merge($simple_ids, $var_child_ids));

        } elseif ($scope === 'category') {
            if ($category_id <= 0) {
                wp_send_json_error([
                    'message' => __('Please select a category.', 'fotisy-bulk-product-price-editor'),
                ]);
            }

            $cat_term = get_term($category_id, 'product_cat');
            if (!$cat_term || is_wp_error($cat_term)) {
                wp_send_json_error([
                    'message' => __('Invalid category selected.', 'fotisy-bulk-product-price-editor'),
                ]);
            }

            $product_list = wc_get_products([
                'status'   => ['publish', 'private', 'draft', 'pending'],
                'category' => [$cat_term->slug],
                'limit'    => -1,
                'return'   => 'ids',
            ]);

            $resolved_ids = [];
            foreach ($product_list as $pid) {
                $p = wc_get_product($pid);
                if (!$p) {
                    continue;
                }
                if ($p->is_type('simple')) {
                    $resolved_ids[] = $pid;
                } elseif ($p->is_type('variable')) {
                    $resolved_ids = array_merge($resolved_ids, $p->get_children());
                }
            }

            $target_ids = array_unique($resolved_ids);

        } elseif ($scope === 'selected_products') {
            if (empty($product_ids)) {
                wp_send_json_error([
                    'message' => __('No products selected. Please check the products you want to edit.', 'fotisy-bulk-product-price-editor'),
                ]);
            }

            $resolved_ids = [];
            foreach ($product_ids as $pid) {
                $p = wc_get_product($pid);
                if (!$p) {
                    continue;
                }
                if ($p->is_type('simple')) {
                    $resolved_ids[] = $pid;
                } elseif ($p->is_type('variable')) {
                    $resolved_ids = array_merge($resolved_ids, $p->get_children());
                }
            }

            $target_ids = array_unique($resolved_ids);

        } elseif ($scope === 'selected_variations') {
            if (empty($variation_ids)) {
                wp_send_json_error([
                    'message' => __('No variations selected. Please check the variations you want to edit.', 'fotisy-bulk-product-price-editor'),
                ]);
            }

            $target_ids = array_unique($variation_ids);

        } else {
            wp_send_json_error([
                'message' => __('Invalid selection scope.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        if (empty($target_ids)) {
            wp_send_json_error([
                'message' => __('No applicable products or variations found for this selection.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        wp_send_json_success([
            'target_ids' => array_values($target_ids),
            'total'      => count($target_ids),
        ]);
    }

    /**
     * Process a batch of target product/variation IDs
     */
    public function process_batch_price() {
        check_ajax_referer('fotisy_cpp_nonce', 'nonce');
        $this->check_permissions();

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below via map absint
        $raw_batch   = isset($_POST['batch_ids']) && is_array($_POST['batch_ids']) ? wp_unslash($_POST['batch_ids']) : [];
        $batch_ids   = array_map('absint', (array) $raw_batch);

        if (empty($batch_ids)) {
            wp_send_json_error([
                'message' => __('Empty batch received.', 'fotisy-bulk-product-price-editor'),
            ]);
        }

        $action_type  = isset($_POST['action_type']) ? sanitize_text_field(wp_unslash($_POST['action_type'])) : '';
        $price_target = isset($_POST['price_target']) ? sanitize_text_field(wp_unslash($_POST['price_target'])) : 'regular';
        $raw_amount   = isset($_POST['amount']) ? sanitize_text_field(wp_unslash($_POST['amount'])) : '0';
        $raw_sale_amt = isset($_POST['sale_amount']) ? sanitize_text_field(wp_unslash($_POST['sale_amount'])) : '0';

        $amount       = (float) wc_format_decimal($raw_amount);
        $sale_amount  = (float) wc_format_decimal($raw_sale_amt);

        $updated_items = 0;
        $parent_variable_ids = [];

        foreach ($batch_ids as $id) {
            if (!current_user_can('edit_post', $id)) {
                continue;
            }

            $product = wc_get_product($id);
            if (!$product || $product->is_type('variable')) {
                // We only modify simple products and variations directly
                continue;
            }

            $regular = $product->get_regular_price();
            $sale    = $product->get_sale_price();

            $new_regular = $regular;
            $new_sale    = $sale;

            switch ($action_type) {
                case 'increase_percentage':
                    if ($amount > 0) {
                        $factor = 1 + ($amount / 100);
                        if (in_array($price_target, ['regular', 'both'], true) && is_numeric($regular)) {
                            $new_regular = round((float) $regular * $factor, 2);
                        }
                        if (in_array($price_target, ['sale', 'both'], true) && is_numeric($sale) && $sale !== '') {
                            $new_sale = round((float) $sale * $factor, 2);
                        }
                    }
                    break;

                case 'decrease_percentage':
                    if ($amount > 0) {
                        $factor = max(0, 1 - ($amount / 100));
                        if (in_array($price_target, ['regular', 'both'], true) && is_numeric($regular)) {
                            $new_regular = max(0, round((float) $regular * $factor, 2));
                        }
                        if (in_array($price_target, ['sale', 'both'], true) && is_numeric($sale) && $sale !== '') {
                            $new_sale = max(0, round((float) $sale * $factor, 2));
                        }
                    }
                    break;

                case 'increase_fixed':
                    if ($amount > 0) {
                        if (in_array($price_target, ['regular', 'both'], true) && is_numeric($regular)) {
                            $new_regular = (float) $regular + $amount;
                        }
                        if (in_array($price_target, ['sale', 'both'], true) && is_numeric($sale) && $sale !== '') {
                            $new_sale = (float) $sale + $amount;
                        }
                    }
                    break;

                case 'decrease_fixed':
                    if ($amount > 0) {
                        if (in_array($price_target, ['regular', 'both'], true) && is_numeric($regular)) {
                            $new_regular = max(0, (float) $regular - $amount);
                        }
                        if (in_array($price_target, ['sale', 'both'], true) && is_numeric($sale) && $sale !== '') {
                            $new_sale = max(0, (float) $sale - $amount);
                        }
                    }
                    break;

                case 'set_regular':
                    $new_regular = max(0, $amount);
                    break;

                case 'set_regular_and_sale':
                    $new_regular = max(0, $amount);
                    $new_sale    = max(0, $sale_amount);
                    break;
            }

            // Ensure sale price is strictly less than regular price if set
            if ($new_sale !== '' && is_numeric($new_sale)) {
                if ((float) $new_sale >= (float) $new_regular || (float) $new_sale <= 0) {
                    $new_sale = ''; // Clear invalid sale price
                }
            }

            $product->set_regular_price($new_regular !== '' ? wc_format_decimal($new_regular) : '');
            $product->set_sale_price($new_sale !== '' ? wc_format_decimal($new_sale) : '');
            $product->set_price($new_sale !== '' ? wc_format_decimal($new_sale) : wc_format_decimal($new_regular));
            $product->save();

            wc_delete_product_transients($id);

            if ($product->is_type('variation')) {
                $parent_id = $product->get_parent_id();
                if ($parent_id) {
                    $parent_variable_ids[$parent_id] = true;
                }
            }

            $updated_items++;
        }

        // Sync parent variable products for updated variations
        foreach (array_keys($parent_variable_ids) as $parent_id) {
            WC_Product_Variable::sync($parent_id);
            wc_delete_product_transients($parent_id);
        }

        wp_send_json_success([
            'updated' => $updated_items,
        ]);
    }
}
