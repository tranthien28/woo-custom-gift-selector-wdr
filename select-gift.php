<?php
/**
 * Gift Selection UI Logic for Woo Discount Rules
 * 
 * This file handles the front-end selection of free gifts. It fetches gift 
 * options from the WDR plugin's rule data and displays them in an accordion format.
 * 
 * Key Features:
 * - Direct database fetch for Buy X Get Y gift data.
 * - Multi-Gift Selection: Supports "Buy 1 Get Multiple" rules where each gift 
 *   can be selected from a different tier/category.
 * - Dynamic filtering based on Product Tags and Rule IDs.
 * - Variation-aware product display.
 * - Quantity-based validation (prevents gift selection if cart quantity is insufficient).
 */

/**
 * Fetch gift products from a specific WDR rule ID
 */
function get_free_gifts_from_discount_rule($existing_rule_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wdr_rules';
    $rule = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE ID = %d AND enabled = 1", $existing_rule_id));
    
    if ($rule) {
        $rule_data = json_decode($rule->buy_x_get_y_adjustments, true);
        if (!empty($rule_data['ranges'])) {
            $grouped_gifts = [];
            $custom_range_names = [
                1 => 'Select Gift Tier 1',
                2 => 'Select Gift Tier 2',
                3 => 'Select Gift Tier 3',
                4 => 'Select Gift Tier 4'
            ];
            
            foreach ($rule_data['ranges'] as $range_index => $range) {
                $range_name = isset($custom_range_names[$range_index + 1]) ? $custom_range_names[$range_index + 1] : 'Tier ' . ($range_index + 1);
                if (!empty($range['products'])) {
                    foreach ($range['products'] as $gift_product_id) {
                        $product = wc_get_product($gift_product_id);

                        if (!$product || !$product->is_in_stock()) continue;

                        if ($product->is_type('variation')) {
                            $parent_id = $product->get_parent_id();
                            $parent_name = get_the_title($parent_id);
                            $attributes = wc_get_formatted_variation($product, true);
                            $variation_name = $parent_name . ' - ' . preg_replace('/(Đối tượng: |Size: |Màu sắc: )/', '', $attributes);
                        } else {
                            $variation_name = $product->get_name();
                        }
                        
                        $grouped_gifts[$range_name][] = [
                            'id'    => $gift_product_id,
                            'name'  => $variation_name,
                            'price' => $product->get_price(),
                            'image' => get_the_post_thumbnail_url($gift_product_id, 'thumbnail') ?: wc_placeholder_img_src(),
                        ];
                    }
                }
            }
            return $grouped_gifts;
        }
    }
    return [];
}

/**
 * CONFIGURATION & FILTERING LOGIC
 * Hardcoded rules for specific product promotions.
 */
$target_tags = ['ctkm-t2-giay-giam-gia-len-den-15','ctkm-t12-giay-giam-len-den-15', 'yonex-bg-65-mua-3-tang-1', 'sale-t6-vot-tang-cau', 'sale-t6-vot-tang-banh', 'mua-10-tang-1-yonex-ac-102', 'ctkm-t7-vcl', 'ctkm-t7-vot-pkl', 'ctkm-t11-ao-quan-strokus', 'ctkm-t11-vot-cau-long', 'ctkm-t11-vot-adidas'];
$product_id = get_the_ID();
$product_tags = wp_get_post_terms($product_id, 'product_tag', ['fields' => 'slugs']);

// Define quantity required based on tags
$required_qty = 1;
if (in_array('yonex-bg-65-mua-3-tang-1', $product_tags)) $required_qty = 3;
elseif (in_array('mua-10-tang-1-yonex-ac-102', $product_tags)) $required_qty = 10;

/**
 * RENDER GIFT SELECTION UI
 */
if (!empty(array_intersect($target_tags, $product_tags))) {
    // Whitelisted Rule IDs for custom selection
    $allowed_rule_ids = [337, 340, 342, 343, 348, 349, 350, 358, 361, 381, 383, 382, 384, 369, 398, 404];
    
    if (in_array($existing_rule_id, $allowed_rule_ids)) {
        $free_gifts = get_free_gifts_from_discount_rule($existing_rule_id);
        if (!empty($free_gifts)) {
?>
            <div id="free-gift-selection">
                <h3>Select your free gift:</h3>
                <div class="accordion">
                    <?php 
                    $first_acc = true;
                    foreach ($free_gifts as $category => $gifts) { ?>
                        <div class="accordion-item <?= ($required_qty == 1 && $first_acc) ? 'is-active' : ''; ?>">
                            <a href="#" class="accordion-title plain">
                                <button class="toggle"><i class="icon-angle-down"></i></button>
                                <span><?= esc_html($category) ?></span>
                            </a>
                            <div class="accordion-inner">
                                <div class="gift-required-overlay">Select required product quantity first</div>
                                <?php
                                $first_gift = true;
                                foreach ($gifts as $gift) {
                                    $checked = ($required_qty == 1 && $first_gift) ? 'checked' : '';
                                ?>
                                    <label class="gift-item-radio">
                                        <input type="radio" name="free_gift[<?= esc_attr($category) ?>]" value="<?= esc_attr($gift['id']) ?>" <?= $checked; ?> />
                                        <img src="<?= esc_url($gift['image']) ?>" class="gift-thumbnail" />
                                        <span class="gift-name"><?= esc_html($gift['name']) ?></span>
                                    </label>
                                <?php
                                    $first_gift = false;
                                }
                                ?>
                            </div>
                        </div>
                    <?php 
                    $first_acc = false;
                    } ?>
                </div>
            </div>

            <style>
                #free-gift-selection h3 { font-size: 1.2em; margin-bottom: 15px; }
                .gift-required-overlay {
                    position: absolute; top: 0; left: 0; width: 100%; height: 100%;
                    background: rgba(255, 255, 255, 0.85); display: flex;
                    align-items: center; justify-content: center;
                    font-weight: bold; color: #cc0000; z-index: 10;
                }
                .accordion-item { position: relative; border: 1px solid #ddd; margin-bottom: 5px; }
                .gift-item-radio { display: flex; align-items: center; padding: 5px; cursor: pointer; border-bottom: 1px solid #eee; }
                .gift-thumbnail { width: 45px; height: 45px; margin: 0 12px; border-radius: 4px; object-fit: cover; }
                .gift-name { font-size: 0.9em; }
            </style>

            <script>
                jQuery(document).ready(function($) {
                    const requiredQty = <?= $required_qty ?>;
                    
                    function updateGiftStatus(currentQty) {
                        if (currentQty >= requiredQty) {
                            $('#free-gift-selection input[type="radio"]').prop('disabled', false);
                            $('.gift-required-overlay').hide();
                        } else {
                            $('.gift-required-overlay').show();
                            $('#free-gift-selection input[type="radio"]').prop('disabled', true).prop('checked', false);
                            $('#selected_free_gifts').val('');
                        }
                    }

                    $('.quantity input.qty').on('input change', function() {
                        updateGiftStatus(parseInt($(this).val(), 10) || 0);
                    });

                    $('#free-gift-selection input[type="radio"]').on('change', function() {
                        let selected = {};
                        $('#free-gift-selection .accordion-item').each(function() {
                            let cat = $(this).find('.accordion-title span').text();
                            let val = $(this).find('input[type="radio"]:checked').val();
                            if (val) selected[cat] = val;
                        });
                        $('#selected_free_gifts').val(JSON.stringify(selected));
                    });

                    // Trigger initial state
                    updateGiftStatus(parseInt($('.quantity input.qty').val(), 10) || 1);

                    $('.single_add_to_cart_button').on('click', function(e) {
                        let currentQty = parseInt($('.quantity input.qty').val(), 10) || 0;
                        if (currentQty >= requiredQty) {
                            let missing = false;
                            $('#free-gift-selection .accordion-item').each(function() {
                                if (!$(this).find('input[type="radio"]:checked').length) missing = true;
                            });
                            if (missing) {
                                e.preventDefault();
                                alert('Please select a free gift for each category before adding to cart.');
                            }
                        }
                    });
                });
            </script>
<?php
        }
    }
}
