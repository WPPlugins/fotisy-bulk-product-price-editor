<?php
/**
 * Admin view template
 *
 * @var array      $products
 * @var int        $page
 * @var int        $total_pages
 * @var string     $search
 * @var string     $base_url
 * @var array      $categories
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap fotisy-cpp-wrap">
    <h1 class="wp-heading-inline">
        <?php esc_html_e('Bulk Product Price Editor - Fotisy', 'fotisy-bulk-product-price-editor'); ?>
    </h1>

    <p class="description">
        <?php esc_html_e('Quickly update prices for WooCommerce products individually or perform powerful mass bulk price updates.', 'fotisy-bulk-product-price-editor'); ?>
    </p>

    <!-- Bulk Operations Panel -->
    <div class="fotisy-cpp-bulk-panel">
        <div class="fotisy-cpp-bulk-panel-header">
            <h2>
                <span class="dashicons dashicons-admin-generic"></span>
                <?php esc_html_e('Mass Bulk Price Operations', 'fotisy-bulk-product-price-editor'); ?>
            </h2>
            <button type="button" class="button button-secondary" id="fotisy-cpp-toggle-panel">
                <?php esc_html_e('Show / Hide Panel', 'fotisy-bulk-product-price-editor'); ?>
            </button>
        </div>

        <div class="fotisy-cpp-bulk-panel-body" id="fotisy-cpp-panel-content">
            <div class="fotisy-cpp-bulk-grid">
                <!-- Step 1: Select Scope -->
                <div class="fotisy-cpp-bulk-col">
                    <label class="fotisy-cpp-label" for="fotisy-bulk-scope">
                        <strong><?php esc_html_e('1. Select Products', 'fotisy-bulk-product-price-editor'); ?></strong>
                    </label>
                    <select id="fotisy-bulk-scope" class="fotisy-cpp-select">
                        <option value="selected_products"><?php esc_html_e('Manually selected products (from table)', 'fotisy-bulk-product-price-editor'); ?></option>
                        <option value="selected_variations"><?php esc_html_e('Manually selected variations (from table)', 'fotisy-bulk-product-price-editor'); ?></option>
                        <option value="category"><?php esc_html_e('Products in a specific category', 'fotisy-bulk-product-price-editor'); ?></option>
                        <option value="all"><?php esc_html_e('All products in store (entire catalog)', 'fotisy-bulk-product-price-editor'); ?></option>
                    </select>

                    <div id="fotisy-category-wrap" class="fotisy-cpp-subfield" style="display: none; margin-top: 10px;">
                        <label for="fotisy-bulk-category">
                            <?php esc_html_e('Choose Category:', 'fotisy-bulk-product-price-editor'); ?>
                        </label>
                        <select id="fotisy-bulk-category" class="fotisy-cpp-select">
                            <option value=""><?php esc_html_e('-- Select category --', 'fotisy-bulk-product-price-editor'); ?></option>
                            <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo esc_attr($cat->term_id); ?>">
                                        <?php echo esc_html($cat->name . ' (' . $cat->count . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div id="fotisy-selection-info" class="fotisy-cpp-subfield" style="margin-top: 8px;">
                        <span class="description">
                            <?php esc_html_e('Use the checkboxes in the table below to select products or variations.', 'fotisy-bulk-product-price-editor'); ?>
                        </span>
                    </div>
                </div>

                <!-- Step 2: Select Action -->
                <div class="fotisy-cpp-bulk-col">
                    <label class="fotisy-cpp-label" for="fotisy-bulk-action">
                        <strong><?php esc_html_e('2. Action', 'fotisy-bulk-product-price-editor'); ?></strong>
                    </label>
                    <select id="fotisy-bulk-action" class="fotisy-cpp-select">
                        <option value="increase_percentage"><?php esc_html_e('Increase by percentage (%)', 'fotisy-bulk-product-price-editor'); ?></option>
                        <option value="decrease_percentage"><?php esc_html_e('Decrease by percentage (%)', 'fotisy-bulk-product-price-editor'); ?></option>
                        <option value="increase_fixed"><?php esc_html_e('Increase by fixed amount', 'fotisy-bulk-product-price-editor'); ?></option>
                        <option value="decrease_fixed"><?php esc_html_e('Decrease by fixed amount', 'fotisy-bulk-product-price-editor'); ?></option>
                        <option value="set_regular"><?php esc_html_e('Set fixed regular price', 'fotisy-bulk-product-price-editor'); ?></option>
                        <option value="set_regular_and_sale"><?php esc_html_e('Set fixed regular & sale price', 'fotisy-bulk-product-price-editor'); ?></option>
                    </select>

                    <div id="fotisy-target-wrap" class="fotisy-cpp-subfield" style="margin-top: 10px;">
                        <label for="fotisy-price-target">
                            <?php esc_html_e('Apply to:', 'fotisy-bulk-product-price-editor'); ?>
                        </label>
                        <select id="fotisy-price-target" class="fotisy-cpp-select">
                            <option value="regular"><?php esc_html_e('Regular price only', 'fotisy-bulk-product-price-editor'); ?></option>
                            <option value="sale"><?php esc_html_e('Sale price only', 'fotisy-bulk-product-price-editor'); ?></option>
                            <option value="both"><?php esc_html_e('Both regular & sale prices', 'fotisy-bulk-product-price-editor'); ?></option>
                        </select>
                    </div>
                </div>

                <!-- Step 3: Enter Value -->
                <div class="fotisy-cpp-bulk-col">
                    <label class="fotisy-cpp-label" for="fotisy-bulk-amount">
                        <strong id="fotisy-amount-label"><?php esc_html_e('3. Value', 'fotisy-bulk-product-price-editor'); ?></strong>
                    </label>

                    <div class="fotisy-cpp-input-group">
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            id="fotisy-bulk-amount"
                            class="fotisy-cpp-input"
                            placeholder="<?php esc_attr_e('Value / Amount', 'fotisy-bulk-product-price-editor'); ?>"
                        >
                    </div>

                    <div id="fotisy-sale-amount-wrap" class="fotisy-cpp-subfield" style="display: none; margin-top: 10px;">
                        <label for="fotisy-bulk-sale-amount">
                            <?php esc_html_e('Sale Price:', 'fotisy-bulk-product-price-editor'); ?>
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            id="fotisy-bulk-sale-amount"
                            class="fotisy-cpp-input"
                            placeholder="<?php esc_attr_e('Sale price', 'fotisy-bulk-product-price-editor'); ?>"
                        >
                    </div>

                    <div style="margin-top: 12px;">
                        <button type="button" class="button button-primary button-large" id="fotisy-run-bulk">
                            <?php esc_html_e('Apply Changes', 'fotisy-bulk-product-price-editor'); ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Progress Bar -->
            <div id="fotisy-bulk-progress" class="fotisy-cpp-progress-wrap" style="display: none;">
                <div class="fotisy-cpp-progress-bar">
                    <div class="fotisy-cpp-progress-fill" style="width: 0%;"></div>
                </div>
                <div class="fotisy-cpp-progress-text">
                    <span id="fotisy-progress-message"><?php esc_html_e('Preparing...', 'fotisy-bulk-product-price-editor'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Search Form -->
    <form method="get" class="fotisy-cpp-search-form">
        <input type="hidden" name="page" value="fotisy-price-editor">

        <input
            type="search"
            name="fotisy_search"
            value="<?php echo esc_attr($search); ?>"
            placeholder="<?php esc_attr_e('Product name or SKU...', 'fotisy-bulk-product-price-editor'); ?>"
        >

        <button type="submit" class="button button-primary">
            <?php esc_html_e('Search', 'fotisy-bulk-product-price-editor'); ?>
        </button>

        <?php if ($search !== ''): ?>
            <a class="button" href="<?php echo esc_url($base_url); ?>">
                <?php esc_html_e('Reset', 'fotisy-bulk-product-price-editor'); ?>
            </a>
        <?php endif; ?>

        <div class="fotisy-cpp-select-all-helpers">
            <button type="button" class="button" id="fotisy-check-all-page">
                <?php esc_html_e('Select all on page', 'fotisy-bulk-product-price-editor'); ?>
            </button>
            <button type="button" class="button" id="fotisy-uncheck-all-page">
                <?php esc_html_e('Deselect all', 'fotisy-bulk-product-price-editor'); ?>
            </button>
        </div>
    </form>

    <?php if (empty($products)): ?>
        <div class="notice notice-info inline">
            <p><?php esc_html_e('No products found.', 'fotisy-bulk-product-price-editor'); ?></p>
        </div>
    <?php endif; ?>

    <?php foreach ($products as $fotisy_product): ?>
        <?php
        $fotisy_product_id  = $fotisy_product->get_id();
        $fotisy_is_variable = $fotisy_product->is_type('variable');
        $fotisy_product_sku = $fotisy_product->get_sku();
        ?>

        <div class="fotisy-cpp-product-card" data-product-id="<?php echo esc_attr($fotisy_product_id); ?>">
            <div class="fotisy-cpp-product-heading">
                <div class="fotisy-cpp-product-title-bar">
                    <label class="fotisy-cpp-checkbox-label">
                        <input
                            type="checkbox"
                            class="fotisy-cpp-select-product"
                            value="<?php echo esc_attr($fotisy_product_id); ?>"
                        >
                        <h3><?php echo esc_html($fotisy_product->get_name()); ?></h3>
                    </label>

                    <?php if ($fotisy_is_variable): ?>
                        <?php $fotisy_variations = $fotisy_product->get_children(); ?>
                        <button type="button" class="button button-small fotisy-cpp-toggle-variations" aria-expanded="false">
                            <span class="dashicons dashicons-arrow-down-alt2"></span>
                            <span class="fotisy-toggle-text">
                                <?php
                                printf(
                                    /* translators: %d: Number of variations */
                                    esc_html__('Show variations (%d)', 'fotisy-bulk-product-price-editor'),
                                    count($fotisy_variations)
                                );
                                ?>
                            </span>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="fotisy-cpp-meta">
                    <span><strong><?php esc_html_e('ID:', 'fotisy-bulk-product-price-editor'); ?></strong> <?php echo esc_html($fotisy_product_id); ?></span>
                    <span class="separator">|</span>
                    <span><strong><?php esc_html_e('SKU:', 'fotisy-bulk-product-price-editor'); ?></strong> <?php echo esc_html($fotisy_product_sku ? $fotisy_product_sku : __('None', 'fotisy-bulk-product-price-editor')); ?></span>
                    <span class="separator">|</span>
                    <span class="fotisy-cpp-type-badge">
                        <?php echo $fotisy_is_variable ? esc_html__('Variable Product', 'fotisy-bulk-product-price-editor') : esc_html__('Simple Product', 'fotisy-bulk-product-price-editor'); ?>
                    </span>
                </div>
            </div>

            <?php if ($fotisy_is_variable): ?>
                <div class="fotisy-cpp-variations-container" style="display: none;">
                    <div class="fotisy-cpp-bulk-bar">
                        <label>
                            <strong><?php esc_html_e('Set regular price for all variations:', 'fotisy-bulk-product-price-editor'); ?></strong>
                        </label>

                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            class="fotisy-cpp-bulk-price"
                            placeholder="<?php esc_attr_e('New price', 'fotisy-bulk-product-price-editor'); ?>"
                        >

                        <button
                            type="button"
                            class="button button-primary fotisy-cpp-bulk-button"
                            data-product="<?php echo esc_attr($fotisy_product_id); ?>"
                        >
                            <?php esc_html_e('Apply to all variations', 'fotisy-bulk-product-price-editor'); ?>
                        </button>

                        <span class="fotisy-cpp-status"></span>

                        <p class="description">
                            <?php esc_html_e('Sets this regular price across all variations. Existing sale prices remain unchanged.', 'fotisy-bulk-product-price-editor'); ?>
                        </p>
                    </div>

                    <table class="fotisy-cpp-table widefat striped">
                        <thead>
                            <tr>
                                <th style="width: 40px;">
                                    <input type="checkbox" class="fotisy-cpp-select-all-vars" title="<?php esc_attr_e('Select all variations', 'fotisy-bulk-product-price-editor'); ?>">
                                </th>
                                <th><?php esc_html_e('Variation', 'fotisy-bulk-product-price-editor'); ?></th>
                                <th><?php esc_html_e('SKU', 'fotisy-bulk-product-price-editor'); ?></th>
                                <th><?php esc_html_e('Regular Price', 'fotisy-bulk-product-price-editor'); ?></th>
                                <th><?php esc_html_e('Sale Price', 'fotisy-bulk-product-price-editor'); ?></th>
                                <th><?php esc_html_e('Action', 'fotisy-bulk-product-price-editor'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($fotisy_variations as $fotisy_var_id):
                                $fotisy_variation = wc_get_product($fotisy_var_id);
                                if (!$fotisy_variation) {
                                    continue;
                                }
                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is properly escaped inside render_product_row
                                echo Fotisy_CPP_Admin::render_product_row($fotisy_variation, true);
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <table class="fotisy-cpp-table widefat striped">
                    <thead>
                        <tr>
                            <th style="width: 40px;"></th>
                            <th><?php esc_html_e('Product', 'fotisy-bulk-product-price-editor'); ?></th>
                            <th><?php esc_html_e('SKU', 'fotisy-bulk-product-price-editor'); ?></th>
                            <th><?php esc_html_e('Regular Price', 'fotisy-bulk-product-price-editor'); ?></th>
                            <th><?php esc_html_e('Sale Price', 'fotisy-bulk-product-price-editor'); ?></th>
                            <th><?php esc_html_e('Action', 'fotisy-bulk-product-price-editor'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is properly escaped inside render_product_row
                        echo Fotisy_CPP_Admin::render_product_row($fotisy_product, false);
                        ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="tablenav">
            <div class="tablenav-pages">
                <?php
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output generated by core paginate_links is safe HTML
                echo paginate_links([
                    'base'      => add_query_arg('fotisy_paged', '%#%'),
                    'format'    => '',
                    'prev_text' => '&laquo; ' . esc_html__('Previous', 'fotisy-bulk-product-price-editor'),
                    'next_text' => esc_html__('Next', 'fotisy-bulk-product-price-editor') . ' &raquo;',
                    'total'     => $total_pages,
                    'current'   => $page,
                ]);
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>
