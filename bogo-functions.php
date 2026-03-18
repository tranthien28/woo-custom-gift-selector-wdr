<?php
/**
 * BOGO Functions for Advanced Woo Discount Rules
 * 
 * This file handles the backend logic for custom free gift selection.
 * It ensures selected gifts are stored in the cart and added as zero-priced items in the order.
 */

/**
 * Inject hidden input to store selected gifts in the product page
 */
add_action('woocommerce_before_add_to_cart_button', function () {
    echo '<input type="hidden" name="selected_free_gifts" id="selected_free_gifts" value="">';
});

/**
 * Capture selected gift data from POST and store it in WooCommerce cart item data
 */
add_filter('woocommerce_add_cart_item_data', function ($cart_item_data, $product_id) {
    if (is_admin() && ! defined('DOING_AJAX'))
        return;
    
    if (isset($_POST['selected_free_gifts']) && !empty($_POST['selected_free_gifts'])) {
        $selected_gifts = json_decode(stripslashes($_POST['selected_free_gifts']), true);
        $cart_item_data['selected_free_gifts'] = $selected_gifts;
    }
    return $cart_item_data;
}, 10, 2);

/**
 * Display selected gifts information in Cart and Checkout pages
 */
add_filter('woocommerce_get_item_data', function ($item_data, $cart_item) {
    if (!empty($cart_item['selected_free_gifts'])) {
        $chosen_gifts = [];
        foreach ($cart_item['selected_free_gifts'] as $gift_id) {
            $product = wc_get_product($gift_id);
            if ($product) {
                $product_name  = $product->get_name();
                $product_url   = get_permalink($gift_id);
                $product_sku   = $product->get_sku();
                $product_image = wp_get_attachment_image_src($product->get_image_id(), 'thumbnail');
                $product_image_html = $product_image ? '<img src="' . esc_url($product_image[0]) . '" width="50" height="50">' : '';
                
                $chosen_gifts[] = sprintf(
                    '<div class="gift-item">
                        <div class="gift-image">%s</div>
                        <div class="gift-info">
                            <a href="%s" target="_blank">%s</a>
                            <br>SKU: %s
                            <input type="hidden" name="gift_product_ids[]" value="%s">
                        </div>
                    </div>',
                    $product_image_html,
                    esc_url($product_url),
                    esc_html($product_name),
                    esc_html($product_sku ? $product_sku : 'N/A'),
                    esc_attr($gift_id)
                );
            }
        }
        if (!empty($chosen_gifts)) {
            $item_data[] = [
                'name'  => '🎁 Free Gift',
                'value' => implode('', $chosen_gifts),
                'display' => implode('', $chosen_gifts),
            ];
        }
    }
    return $item_data;
}, 10, 2);

/**
 * Add selected gifts as separate order items with zero price during order creation
 */
add_action('woocommerce_checkout_create_order', function ($order, $data) {
    foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
        if (!empty($cart_item['selected_free_gifts']) && is_array($cart_item['selected_free_gifts'])) {
            foreach ($cart_item['selected_free_gifts'] as $gift_id) {
                $gift_product = wc_get_product($gift_id);

                if ($gift_product && ($gift_product->is_type('simple') || $gift_product->is_type('variation'))) {
                    $gift_item = new WC_Order_Item_Product();

                    if ($gift_product->is_type('variation')) {
                        $gift_item->set_product_id($gift_product->get_parent_id());
                        $gift_item->set_variation_id($gift_product->get_id());
                    } else {
                        $gift_item->set_product_id($gift_product->get_id());
                        $gift_item->set_variation_id(0);
                    }

                    $gift_item->set_name($gift_product->get_name());
                    $gift_item->set_quantity(1); 
                    $gift_item->set_total(0);
                    $gift_item->set_subtotal(0);
                    
                    // Critical for Inventory Sync (e.g., KiotViet)
                    $gift_item->add_meta_data('_gift_product', 'Free Gift', true);
                    $gift_item->add_meta_data('_is_free_gift', 'yes', true); 
                    
                    $order->add_item($gift_item);
                }
            }
        }
    }
}, 20, 2);

/**
 * DISABLE DEFAULT PLUGIN ACTIONS
 * We remove the default BOGO/BXGY auto-add features of "Woo Discount Rules" 
 * to take full control over the gift selection process.
 */
remove_action('woocommerce_after_calculate_totals', ['WDRPro\App\Rules\BOGO', 'handleAutoAddFreeProducts'], 100);
remove_action('woocommerce_after_calculate_totals', ['WDRPro\App\Rules\BOGO', 'handleAutoAddFreeProductsBXGY'], 100);
remove_action('woocommerce_after_calculate_totals', ['WDRPro\App\Rules\BXGYAutoAdd', 'handleAutoAddDiscountProducts'], 100);
remove_action('woocommerce_remove_cart_item', ['WDRPro\App\Rules\BXGYAutoAdd', 'updateRemovedProductInSession'], 10);
remove_action('woocommerce_after_cart_item_quantity_update', ['WDRPro\App\Rules\BXGYAutoAdd', 'updateAlteredProductInSession'], 10);
remove_action('woocommerce_after_calculate_totals', ['WDRPro\App\Rules\BXGYAutoAdd', 'autoRemoveProducts'], 99);
