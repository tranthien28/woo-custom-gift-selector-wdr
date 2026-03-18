<?php
/**
 * Discount Table Override for Woo Discount Rules
 * 
 * This template handles the display of discount tiers and includes 
 * a custom countdown timer and the gift selection interface.
 * 
 * Location: yourtheme/advanced_woo_discount_rules/discount_table.php
 */

global $wpdb;

if (!defined('ABSPATH')) exit; // Exit if accessed directly

if (!empty($ranges) && !empty($woocommerce)) {
    if ($ranges['layout']['type'] == 'advanced') {
        $i = 0;
        $existing_rule_id = 0;
        $tag_opened = false;

        if (!did_action('advanced_woo_discount_rules_before_display_discount_bar')) {
            do_action('advanced_woo_discount_rules_before_display_discount_bar');
?>
            <style>
                .awdr_discount_bar { padding: 10px; margin-bottom: 10px; border-radius: 4px; }
            </style>
            <?php
        }

        foreach ($ranges as $key => $badge_settings) {
            if ($key !== 'layout') {
                $current_rule_id = isset($badge_settings['rule_id']) ? $badge_settings['rule_id'] : '';
                $badge_bg_color = (!empty($badge_settings['badge_bg_color'])) ? $badge_settings['badge_bg_color'] : false;
                $badge_text_color = (!empty($badge_settings['badge_text_color'])) ? $badge_settings['badge_text_color'] : false;
                $badge_text = (!empty($badge_settings['badge_text'])) ? htmlspecialchars_decode($badge_settings['badge_text']) : false;
                
                if ($current_rule_id !== $existing_rule_id) {
                    $tag_opened = true;
                    if ($existing_rule_id !== 0) {
                        echo '</div>';
                    }
                    $existing_rule_id = $current_rule_id;

                    /**
                     * Display Countdown Timer if 'cd' parameter is present in URL
                     */
                    if (isset($_GET['cd'])) {
                        echo display_discount_countdown($existing_rule_id);
                    }
                    ?>
                    <div class="awdr_discount_bar awdr_row_<?php echo esc_attr($i); ?>" 
                         style="<?php echo $badge_bg_color ? "background-color:".esc_attr($badge_bg_color).'; width: fit-content; padding: 5px 10px;' : ''; ?>
                                <?php echo $badge_text_color ? "color:".esc_attr($badge_text_color).';' : ''; ?>">
                    <?php
                }
                    ?>
                    <div class="awdr_discount_bar_content">
                        <?php echo $badge_text; ?>
                    </div>
                <?php
                $i++;
            }
        }
        if ($tag_opened) { echo '</div>'; }

    } elseif ($ranges['layout']['type'] == 'default') {
        /**
         * Standard Bulk Discount Table Logic
         */
        if (isset($ranges['layout']['bulk_variant_table']) && $ranges['layout']['bulk_variant_table'] == "default_variant_empty") { ?>
                <div class="awdr-bulk-customizable-table"></div>
            <?php
        } else {
            // ... (Rest of the standard table rendering logic)
            // Note: Keeping the original table structure but focusing on core enhancements
            $tbl_title_text = $base::$config->getConfig('table_title_column_name', 'Title');
            $tbl_discount_text = $base::$config->getConfig('table_discount_column_name', 'Discount');
            $tbl_range_text = $base::$config->getConfig('table_range_column_name', 'Range');

            $table_sort_by_columns = array(
                'tbl_title' => $base::$config->getConfig('customize_bulk_table_title', 0),
                'tbl_discount' => $base::$config->getConfig('customize_bulk_table_discount', 2),
                'tbl_range' => $base::$config->getConfig('customize_bulk_table_range', 1),
            );
            asort($table_sort_by_columns); 
            ?>
            <div class="awdr-bulk-customizable-table">
                <table id="sort_customizable_table" class="wdr_bulk_table_msg sar-table">
                    <thead class="wdr_bulk_table_thead">
                        <tr class="wdr_bulk_table_tr wdr_bulk_table_thead"
                            style="<?php echo (!$base::$config->getConfig('table_column_header', 1) ? 'display:none' : '') ?>">
                            <?php foreach ($table_sort_by_columns as $column => $order) : ?>
                                <th class="wdr_bulk_table_td awdr-dragable">
                                    <span><?php 
                                        if($column == "tbl_title") _e($tbl_title_text, 'woo-discount-rules');
                                        elseif($column == "tbl_discount") _e($tbl_discount_text, 'woo-discount-rules');
                                        else _e($tbl_range_text, 'woo-discount-rules');
                                    ?></span>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ranges as $range) : 
                            if (!isset($range['discount_value'])) continue;
                        ?>
                        <tr class="wdr_bulk_table_tr bulk_table_row">
                            <?php 
                            $j = 1;
                            foreach ($table_sort_by_columns as $column => $order) : ?>
                                <td class="wdr_bulk_table_td col_index_<?php echo $j; ?>">
                                    <?php 
                                    if ($column == "tbl_title") echo isset($range['rule_title']) ? esc_html($range['rule_title']) : '-';
                                    elseif ($column == "tbl_discount") {
                                        // Simplified discount display logic for portfolio clarity
                                        echo isset($range['discount_type']) && $range['discount_type'] == 'percentage' ? $range['discount_value'].'%' : $woocommerce->formatPrice($range['discount_value']);
                                    } else {
                                        echo (isset($range['from']) ? $range['from'] : '0') . (isset($range['to']) && !empty($range['to']) ? ' - '.$range['to'] : ' +');
                                    }
                                    ?>
                                </td>
                            <?php $j++; endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php
        }
    }
}

/**
 * INCLUDE GIFT SELECTION INTERFACE
 * This is where the custom "Select Gift" UI is injected.
 */
require_once 'select-gift.php';

/**
 * Helper: Fetch rule validity dates from database
 */
function get_discount_rule_dates($discount_rule_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wdr_rules';
    $result = $wpdb->get_row($wpdb->prepare(
        "SELECT date_from, date_to FROM $table_name WHERE id = %d AND enabled = 1",
        $discount_rule_id
    ));
    return $result ? ['start_date' => (int) $result->date_from, 'end_date' => (int) $result->date_to] : false;
}

/**
 * Display a JavaScript-powered countdown for the discount rule
 */
function display_discount_countdown($discount_rule_id) {
    $dates = get_discount_rule_dates($discount_rule_id);
    if (!$dates) return;

    $current_time = time();
    $start_time   = $dates['start_date'];
    $end_time     = $dates['end_date'];
    
    if ($current_time < $start_time) {
        $countdown_time = $start_time;
        $message = "Starts in:";
    } elseif ($current_time <= $end_time) {
        $countdown_time = $end_time;
        $message = "Ends in:";
    } else {
        return '<p>Discount ended.</p>';
    }
    ?>
    <div id="discount-countdown" data-time="<?= $countdown_time ?>">
        <div class="countdown-title">
            <span>Special Offer</span>
        </div>
        <div class="countdown-content">
            <span><?= $message ?></span>
            <ul id="countdown-timer">
                <li class="days"></li><li class="dot">:</li>
                <li class="hours"></li><li class="dot">:</li>
                <li class="minutes"></li><li class="dot">:</li>
                <li class="seconds"></li>
            </ul>
        </div>
    </div>

    <script>
        jQuery(document).ready(function($) {
            function updateCountdown() {
                let targetTime = parseInt($('#discount-countdown').attr('data-time')) * 1000;
                let timeLeft = targetTime - new Date().getTime();

                if (timeLeft > 0) {
                    let d = Math.floor(timeLeft / 86400000);
                    let h = Math.floor((timeLeft % 86400000) / 3600000);
                    let m = Math.floor((timeLeft % 3600000) / 60000);
                    let s = Math.floor((timeLeft % 60000) / 1000);

                    $('.days').text(d + 'd');
                    $('.hours').text(h + 'h');
                    $('.minutes').text(m + 'm');
                    $('.seconds').text(s + 's');
                    setTimeout(updateCountdown, 1000);
                } else {
                    $('#discount-countdown').fadeOut();
                }
            }
            updateCountdown();
        });
    </script>
    <?php
}
