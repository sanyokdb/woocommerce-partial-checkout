<?php
/**
 * Класс для выбора товаров на странице оформления заказа
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPC_Checkout_Partial {

    public function __construct() {
        // Добавляем скрипты и стили на страницу checkout
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_checkout_assets' ) );
        
        // Добавляем таблицу выбора товаров перед формой оформления
        add_action( 'woocommerce_checkout_before_customer_details', array( $this, 'display_checkout_items_table' ), 5 );
        
        // AJAX для обновления товаров в checkout
        add_action( 'wp_ajax_wpc_update_checkout_items', array( $this, 'ajax_update_checkout_items' ) );
        add_action( 'wp_ajax_nopriv_wpc_update_checkout_items', array( $this, 'ajax_update_checkout_items' ) );
    }

    /**
     * Подключаем assets для checkout
     */
    public function enqueue_checkout_assets() {
        if ( is_checkout() && ! is_order_received_page() ) {
            wp_enqueue_script(
                'wpc-checkout-partial',
                WPC_PLUGIN_URL . 'assets/js/checkout-partial.js',
                array( 'jquery' ),
                WPC_PLUGIN_VERSION,
                true
            );

            wp_localize_script(
                'wpc-checkout-partial',
                'wpc_checkout_vars',
                array(
                    'ajax_url' => admin_url( 'admin-ajax.php' ),
                    'nonce' => wp_create_nonce( 'wpc_checkout_nonce' ),
                )
            );

            wp_enqueue_style(
                'wpc-checkout-partial',
                WPC_PLUGIN_URL . 'assets/css/checkout-partial.css',
                array(),
                WPC_PLUGIN_VERSION
            );
        }
    }

    /**
     * Выводим таблицу товаров на checkout
     */
    public function display_checkout_items_table() {
        if ( WC()->cart->is_empty() ) {
            return;
        }

        $cart = WC()->cart->get_cart();
        
        ?>
        <div class="wpc-checkout-items-section">
            <h3>Выберите товары для оплаты</h3>
            <p class="wpc-checkout-info">Вы можете исключить товары из текущего заказа. Они будут сохранены в вашей корзине.</p>
            
            <table class="wpc-checkout-items-table">
                <thead>
                    <tr>
                        <th class="wpc-col-select">
                            <input type="checkbox" class="wpc-checkout-select-all" checked>
                        </th>
                        <th class="wpc-col-product">Товар</th>
                        <th class="wpc-col-price">Цена</th>
                        <th class="wpc-col-quantity">Количество</th>
                        <th class="wpc-col-total">Итого</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $cart as $cart_item_key => $cart_item ) : ?>
                        <?php
                        $product = $cart_item['data'];
                        $quantity = $cart_item['quantity'];
                        $price = (float) $product->get_price();
                        $total = $price * $quantity;
                        ?>
                        <tr class="wpc-checkout-item" data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>">
                            <td class="wpc-col-select">
                                <input type="checkbox" class="wpc-checkout-item-checkbox" data-cart-key="<?php echo esc_attr( $cart_item_key ); ?>" checked>
                            </td>
                            <td class="wpc-col-product">
                                <strong><?php echo esc_html( $product->get_name() ); ?></strong>
                                <?php if ( $product->get_sku() ) : ?>
                                    <br><small>SKU: <?php echo esc_html( $product->get_sku() ); ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="wpc-col-price">
                                <?php echo wp_kses_post( wc_price( $price ) ); ?>
                            </td>
                            <td class="wpc-col-quantity">
                                <span class="quantity-display"><?php echo esc_html( $quantity ); ?></span>
                            </td>
                            <td class="wpc-col-total">
                                <strong><?php echo wp_kses_post( wc_price( $total ) ); ?></strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="wpc-checkout-totals">
                        <td colspan="4" style="text-align: right;">
                            <strong>Выбрано товаров:</strong>
                        </td>
                        <td class="wpc-checkout-total">
                            <strong id="wpc-checkout-total">
                                <?php echo wp_kses_post( wc_price( WC()->cart->get_subtotal() ) ); ?>
                            </strong>
                        </td>
                    </tr>
                </tfoot>
            </table>

            <div class="wpc-checkout-controls">
                <button type="button" class="button button-secondary wpc-checkout-select-all-btn">✓ Выбрать всё</button>
                <button type="button" class="button button-secondary wpc-checkout-unselect-all-btn">✗ Снять выделение</button>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX: Обновить товары в checkout
     */
    public function ajax_update_checkout_items() {
        check_ajax_referer( 'wpc_checkout_nonce', 'nonce' );

        $selected_keys = isset( $_POST['selected_keys'] ) ? array_map( 'sanitize_text_field', (array) $_POST['selected_keys'] ) : array();

        error_log( 'WPC Checkout: ajax_update_checkout_items - selected_keys: ' . print_r( $selected_keys, true ) );

        if ( empty( $selected_keys ) ) {
            wp_send_json_error( array( 'message' => 'Выберите хотя бы один товар' ) );
        }

        // Сохраняем невыбранные товары
        $unselected_items = array();
        $total = 0;

        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            $product = $cart_item['data'];
            $quantity = $cart_item['quantity'];
            $price = (float) $product->get_price();
            $item_total = $price * $quantity;

            if ( ! in_array( $cart_item_key, $selected_keys ) ) {
                // Это невыбранный товар
                $unselected_items[ $cart_item_key ] = array(
                    'product_id'   => $cart_item['product_id'],
                    'quantity'     => $quantity,
                    'variation_id' => isset( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : 0,
                    'variation'    => isset( $cart_item['variation'] ) ? $cart_item['variation'] : array(),
                );
            } else {
                // Это выбранный товар, добавляем к сумме
                $total += $item_total;
            }
        }

        error_log( 'WPC Checkout: невыбранные товары: ' . print_r( $unselected_items, true ) );
        error_log( 'WPC Checkout: итоговая сумма: ' . $total );

        // Сохраняем в сессию
        WC()->session->set( 'wpc_unselected_items', $unselected_items );
        WC()->session->set( 'wpc_checkout_items_updated', true );

        wp_send_json_success( array(
            'total' => wc_price( $total ),
            'unselected_count' => count( $unselected_items ),
        ) );
    }
}