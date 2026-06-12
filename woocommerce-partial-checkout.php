<?php
/**
 * Plugin Name: WooCommerce Partial Checkout
 * Plugin URI: https://example.com
 * Description: Позволяет покупателям выбирать отдельные товары из корзины для оформления заказа
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: woocommerce-partial-checkout
 * Domain Path: /languages
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Определяем константы плагина
define( 'WPC_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPC_PLUGIN_VERSION', '1.0.0' );

// Подключаем классы
require_once WPC_PLUGIN_PATH . 'includes/class-partial-checkout.php';
require_once WPC_PLUGIN_PATH . 'includes/class-cart-handler.php';
require_once WPC_PLUGIN_PATH . 'includes/class-wpc-settings.php';

/**
 * Инициализация плагина
 */
function wpc_init() {
    new WPC_Partial_Checkout();
    new WPC_Cart_Handler();
    new WPC_Settings();
}
add_action( 'plugins_loaded', 'wpc_init' );

/**
 * Активация плагина
 */
function wpc_activate() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        wp_die( 'WooCommerce Partial Checkout требует установленный WooCommerce' );
    }
}
register_activation_hook( __FILE__, 'wpc_activate' );