# Inward Loyalty Rewards Hub

[![WordPress Tested](https://img.shields.io/badge/WordPress-5.8%2B-blue.svg)](https://wordpress.org)
[![WooCommerce Tested](https://img.shields.io/badge/WooCommerce-5.0%2B-purple.svg)](https://woocommerce.com)
[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-informational.svg)](https://php.net)
[![License](https://img.shields.io/badge/License-GPLv2%2B-green.svg)](http://www.gnu.org/licenses/gpl-2.0.txt)

> **Comprehensive WooCommerce Loyalty Points, Rewards, and Multi-Tier Customer Engagement System.**

Inward Loyalty Rewards Hub transforms your WooCommerce store into a repeat-purchase driver. Reward customers with points for spending, completing orders, and unlocking exclusive membership tiers with custom point multipliers.

---

## ✨ Features

- **Dynamic Points Earning Rules**: Configure customizable point-to-currency ratios (e.g. 1 point per 100 LKR spent).
- **Multi-Tier Customer Levels**: Create **Bronze, Silver, Gold, and Platinum** tiers with dynamic point multiplier bonuses.
- **Instant Checkout & Cart Redemption**: Allow customers to convert points into instant discount coupons directly via AJAX.
- **Dedicated My Account Loyalty Portal**: Clean customer hub displaying point balance, tier progress bar, redeemable rewards, and full transaction history.
- **Admin Analytics & Dashboard**: Real-time KPI cards, point issuance vs. redemption charts, and customer management.
- **Audit Logs & Manual Adjustments**: Store managers can credit or debit customer points directly with audit notes.
- **High-Performance Order Storage (HPOS) Compatible**: Fully declared support for WooCommerce HPOS and Cart & Checkout Blocks.

---

## 📁 Repository Branches

This repository follows a structured branching workflow:

- **`main`**: Production-ready, stable releases.
- **`develop`**: Active development and integration branch.
- **`feature/admin-dashboard`**: Admin UI, navigation, analytics, and management views.
- **`feature/checkout-redemption`**: Cart/checkout AJAX points conversion and discount mechanisms.
- **`feature/customer-portal`**: WooCommerce My Account loyalty tabs, points history, and guest landing page.

---

## 🚀 Installation

1. Clone or download this repository into your WordPress plugins folder:
   ```bash
   cd wp-content/plugins/
   git clone https://github.com/sadeepasewmini/inward-loyalty-rewards-hub.git
   ```
2. Activate the plugin through the **Plugins** screen in WordPress (`Plugins > Installed Plugins`).
3. Ensure **WooCommerce** is active.
4. Navigate to the **Inward Loyalty** menu in your WordPress Admin sidebar to configure settings.

---

## 🛠️ Tech Stack & Requirements

- **WordPress:** 5.8+ (Tested up to 7.1)
- **WooCommerce:** 5.0+ (Tested up to 9.6)
- **PHP:** 7.4 or higher
- **Compatibility:** HPOS (`custom_order_tables`) & `cart_checkout_blocks`

---

## 📄 License

This project is licensed under the GPL-2.0+ License - see the [LICENSE](http://www.gnu.org/licenses/gpl-2.0.txt) for details.
