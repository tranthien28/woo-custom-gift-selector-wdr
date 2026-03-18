# WooCommerce Custom Gift Selection (WDR Extension)

An advanced extension for the [WooCommerce Discount Rules](https://wordpress.org/plugins/woo-discount-rules/) plugin that allows customers to manually select free gifts from multiple tiers directly on the product page. 

This project demonstrates a high-level **Template Override** and custom logic integration for complex BOGO/BXGY promotional scenarios.

## 🚀 Key Features

- **Interactive Multi-Gift Selection**: Supports "Buy 1 Get Multiple" rules where each gift is selectable from different categories.
- **Inventory Sync Ready**: Fully compatible with inventory sync plugins like `sync_kiotviet_stock`. Gifts are added with original **SKUs** to ensure automatic stock deduction in systems like **KiotViet**.
- **Official Override Standard**: Follows [Flycart's Template Override Guidelines](https://docs.flycart.org/en/articles/4230405-display-discount-table).
- **Dynamic Validation**: Real-time jQuery validation ensures gifts are only selectable when quantity requirements are met.

## 📁 Project Structure

*   `advanced_woo_discount_rules/`: The core template override folder. **(Must keep this exact name for the override to work)**.
    *   `discount_table.php`: The overridden table template.
    *   `select-gift.php`: The frontend selection engine.
*   `bogo-functions.php`: Backend logic for cart and order processing.
*   `functions.php`: Example integration code.

## 🛠 Installation & Setup

To use this logic in your WordPress theme, follow these steps:

1.  **Clone the Repository**:
    ```bash
    git clone https://github.com/teknix-nguyen/woo-custom-gift-selector-wdr.git
    ```

2.  **Deploy the Override**:
    Copy the `advanced_woo_discount_rules` folder into your active theme's root directory:
    `/wp-content/themes/<your-theme>/advanced_woo_discount_rules/`
    
    *Note: The folder name **must** be `advanced_woo_discount_rules` as required by the Flycart plugin for template recognition.*

3.  **Include Backend Logic**:
    Add the following line to your theme's `functions.php`:
    ```php
    // ========================== BOGO LOGIC ============================ //
    require_once 'advanced_woo_discount_rules/bogo-functions.php';
    ```

## 📝 Configuration

The logic is optimized for high-performance "hardcoded" rules. You can customize targets in `select-gift.php`:
- Update `$target_tags` with your promotional product tags.
- Update `$allowed_rule_ids` with your WDR Rule IDs from the database.
