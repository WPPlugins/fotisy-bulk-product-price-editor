/* global fotisyCppData */
jQuery(function($) {
    'use strict';

    const ajaxUrl = fotisyCppData.ajaxUrl;
    const nonce   = fotisyCppData.nonce;
    const i18n    = fotisyCppData.i18n;

    // Toggle mass bulk operations panel
    $('#fotisy-cpp-toggle-panel').on('click', function() {
        $('#fotisy-cpp-panel-content').slideToggle(200);
    });

    // Toggle product variations accordion
    $(document).on('click', '.fotisy-cpp-toggle-variations', function(e) {
        e.preventDefault();
        const button = $(this);
        const card   = button.closest('.fotisy-cpp-product-card');
        const box    = card.find('.fotisy-cpp-variations-container');
        const icon   = button.find('.dashicons');
        const text   = button.find('.fotisy-toggle-text');
        const count  = box.find('.fotisy-cpp-select-variation').length;

        box.slideToggle(200, function() {
            const isVisible = box.is(':visible');
            button.attr('aria-expanded', isVisible);
            if (isVisible) {
                icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
                text.text(i18n.hideVariations.replace('%d', count));
            } else {
                icon.removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
                text.text(i18n.showVariations.replace('%d', count));
            }
        });
    });

    // Handle scope selection changes
    $('#fotisy-bulk-scope').on('change', function() {
        const scope = $(this).val();

        if (scope === 'category') {
            $('#fotisy-category-wrap').slideDown(150);
            $('#fotisy-selection-info').slideUp(150);
        } else if (scope === 'selected_products' || scope === 'selected_variations') {
            $('#fotisy-category-wrap').slideUp(150);
            $('#fotisy-selection-info').slideDown(150);
        } else {
            $('#fotisy-category-wrap').slideUp(150);
            $('#fotisy-selection-info').slideUp(150);
        }
    }).trigger('change');

    // Handle action selection changes
    $('#fotisy-bulk-action').on('change', function() {
        const action = $(this).val();

        if (action === 'increase_percentage' || action === 'decrease_percentage') {
            $('#fotisy-target-wrap').slideDown(150);
            $('#fotisy-sale-amount-wrap').slideUp(150);
            $('#fotisy-amount-label').text('3. Percentage (%)');
            $('#fotisy-bulk-amount').attr('placeholder', 'e.g. 10');
        } else if (action === 'increase_fixed' || action === 'decrease_fixed') {
            $('#fotisy-target-wrap').slideDown(150);
            $('#fotisy-sale-amount-wrap').slideUp(150);
            $('#fotisy-amount-label').text('3. Fixed Amount');
            $('#fotisy-bulk-amount').attr('placeholder', 'e.g. 150');
        } else if (action === 'set_regular') {
            $('#fotisy-target-wrap').slideUp(150);
            $('#fotisy-sale-amount-wrap').slideUp(150);
            $('#fotisy-amount-label').text('3. Regular Price');
            $('#fotisy-bulk-amount').attr('placeholder', 'e.g. 1999');
        } else if (action === 'set_regular_and_sale') {
            $('#fotisy-target-wrap').slideUp(150);
            $('#fotisy-sale-amount-wrap').slideDown(150);
            $('#fotisy-amount-label').text('3. Regular Price');
            $('#fotisy-bulk-amount').attr('placeholder', 'e.g. 2499');
        }
    }).trigger('change');

    // Select/Deselect all variations of a product
    $('.fotisy-cpp-select-all-vars').on('change', function() {
        const isChecked = $(this).is(':checked');
        $(this).closest('table').find('.fotisy-cpp-select-variation').prop('checked', isChecked);
    });

    // Parent product checkbox automatically toggles all child variation checkboxes
    $('.fotisy-cpp-select-product').on('change', function() {
        const isChecked = $(this).is(':checked');
        $(this).closest('.fotisy-cpp-product-card').find('.fotisy-cpp-select-variation, .fotisy-cpp-select-all-vars').prop('checked', isChecked);
    });

    // Helper buttons: Select/Deselect all on page
    $('#fotisy-check-all-page').on('click', function() {
        $('.fotisy-cpp-select-product, .fotisy-cpp-select-variation, .fotisy-cpp-select-all-vars').prop('checked', true);
    });

    $('#fotisy-uncheck-all-page').on('click', function() {
        $('.fotisy-cpp-select-product, .fotisy-cpp-select-variation, .fotisy-cpp-select-all-vars').prop('checked', false);
    });

    // Execute Mass Bulk Price Update
    $('#fotisy-run-bulk').on('click', function() {
        const runBtn      = $(this);
        const scope       = $('#fotisy-bulk-scope').val();
        const actionType  = $('#fotisy-bulk-action').val();
        const priceTarget = $('#fotisy-price-target').val();
        const amount      = $('#fotisy-bulk-amount').val();
        const saleAmount  = $('#fotisy-bulk-sale-amount').val();
        const categoryId  = $('#fotisy-bulk-category').val();

        // Validations
        if (amount === '' || !Number.isFinite(Number(amount)) || Number(amount) < 0) {
            alert(i18n.enterAmountWarning);
            $('#fotisy-bulk-amount').focus();
            return;
        }

        if (actionType === 'set_regular_and_sale') {
            if (saleAmount === '' || !Number.isFinite(Number(saleAmount)) || Number(saleAmount) < 0) {
                alert(i18n.enterSaleAmountWarning);
                $('#fotisy-bulk-sale-amount').focus();
                return;
            }
        }

        let selectedProducts = [];
        let selectedVariations = [];

        if (scope === 'category') {
            if (!categoryId) {
                alert(i18n.selectCategoryWarning);
                $('#fotisy-bulk-category').focus();
                return;
            }
        } else if (scope === 'selected_products') {
            $('.fotisy-cpp-select-product:checked').each(function() {
                selectedProducts.push($(this).val());
            });
            if (selectedProducts.length === 0) {
                alert(i18n.selectProductsWarning);
                return;
            }
        } else if (scope === 'selected_variations') {
            $('.fotisy-cpp-select-variation:checked').each(function() {
                selectedVariations.push($(this).val());
            });
            if (selectedVariations.length === 0) {
                alert(i18n.selectVariationsWarning);
                return;
            }
        }

        if (!confirm(i18n.confirmMassBulk)) {
            return;
        }

        runBtn.prop('disabled', true).text(i18n.updating);
        const progressWrap = $('#fotisy-bulk-progress');
        const progressFill = progressWrap.find('.fotisy-cpp-progress-fill');
        const progressMsg  = $('#fotisy-progress-message');

        progressWrap.slideDown(200);
        progressFill.css('width', '5%');
        progressMsg.text(i18n.saving);

        // Step 1: Get Target IDs from server
        $.post(ajaxUrl, {
            action: 'fotisy_cpp_get_bulk_targets',
            nonce: nonce,
            scope: scope,
            category_id: categoryId,
            product_ids: selectedProducts,
            variation_ids: selectedVariations
        }, function(response) {
            if (!response.success || !response.data?.target_ids || response.data.target_ids.length === 0) {
                alert(response.data?.message || i18n.error);
                finishBulkRun();
                return;
            }

            const targetIds = response.data.target_ids;
            const total = targetIds.length;
            const batchSize = 10;
            let currentOffset = 0;
            let totalProcessed = 0;

            function processNextBatch() {
                if (currentOffset >= total) {
                    progressFill.css('width', '100%');
                    progressMsg.text(i18n.batchCompleted.replace('%d', totalProcessed));
                    setTimeout(function() {
                        finishBulkRun();
                        // Reload page to reflect updated prices cleanly
                        window.location.reload();
                    }, 1200);
                    return;
                }

                const batch = targetIds.slice(currentOffset, currentOffset + batchSize);
                const percent = Math.round((currentOffset / total) * 100);
                progressFill.css('width', Math.max(5, percent) + '%');
                progressMsg.text(
                    i18n.processingBatch
                        .replace('%1$d', currentOffset + 1)
                        .replace('%2$d', Math.min(currentOffset + batch.length, total))
                        .replace('%3$d', total)
                );

                $.post(ajaxUrl, {
                    action: 'fotisy_cpp_process_batch_price',
                    nonce: nonce,
                    batch_ids: batch,
                    action_type: actionType,
                    price_target: priceTarget,
                    amount: amount,
                    sale_amount: saleAmount
                }, function(res) {
                    if (res.success) {
                        totalProcessed += (res.data?.updated || 0);
                        currentOffset += batchSize;
                        processNextBatch();
                    } else {
                        alert(res.data?.message || i18n.error);
                        finishBulkRun();
                    }
                }).fail(function() {
                    alert(i18n.networkError);
                    finishBulkRun();
                });
            }

            processNextBatch();

        }).fail(function() {
            alert(i18n.networkError);
            finishBulkRun();
        });

        function finishBulkRun() {
            runBtn.prop('disabled', false).text('Apply Changes');
        }
    });

    // Single product or variation price update
    $(document).on('click', '.fotisy-cpp-save', function() {
        const button = $(this);
        const row    = button.closest('tr');

        const regular = row.find('.fotisy-cpp-regular').val();
        const sale    = row.find('.fotisy-cpp-sale').val();
        const status  = row.find('.fotisy-cpp-status');

        button.prop('disabled', true).text(i18n.saving);
        status.removeClass('success error').text('');

        $.post(ajaxUrl, {
            action: 'fotisy_cpp_save_price',
            nonce: nonce,
            product_id: button.data('product'),
            regular_price: regular,
            sale_price: sale
        }, function(response) {
            if (response.success) {
                status.addClass('success').text(response.data?.message || i18n.saved);
            } else {
                status.addClass('error').text(response.data?.message || i18n.error);
            }
        }).fail(function() {
            status.addClass('error').text(i18n.networkError);
        }).always(function() {
            button.prop('disabled', false).text(i18n.update);
        });
    });

    // Bulk regular price update across all variations of a single product
    $(document).on('click', '.fotisy-cpp-bulk-button', function() {
        const button = $(this);
        const box    = button.closest('.fotisy-cpp-bulk-bar');
        const price  = box.find('.fotisy-cpp-bulk-price').val();
        const status = box.find('.fotisy-cpp-status');

        if (price === '' || !Number.isFinite(Number(price)) || Number(price) < 0) {
            alert(i18n.enterValidPrice);
            return;
        }

        if (!confirm(i18n.confirmBulkUpdate)) {
            return;
        }

        button.prop('disabled', true).text(i18n.updating);
        status.removeClass('success error').text('');

        $.post(ajaxUrl, {
            action: 'fotisy_cpp_bulk_price',
            nonce: nonce,
            product_id: button.data('product'),
            regular_price: price
        }, function(response) {
            if (response.success) {
                status.addClass('success').text(response.data?.message || i18n.saved);

                // Update input values on rendered table rows
                const productBox = button.closest('.fotisy-cpp-product-card');
                productBox.find('.fotisy-cpp-regular').val(price);
            } else {
                status.addClass('error').text(response.data?.message || i18n.error);
            }
        }).fail(function() {
            status.addClass('error').text(i18n.networkError);
        }).always(function() {
            button.prop('disabled', false).text(i18n.applyToAllVariations);
        });
    });
});
