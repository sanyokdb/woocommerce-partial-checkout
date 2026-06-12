<?php
/**
 * Основной класс плагина
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPC_Partial_Checkout {

    public function __construct() {
        // Подключаем скрипты и стили
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        
        // По умолчанию добавляем контролы после таблицы корзины
        add_action( 'woocommerce_after_cart_table', array( $this, 'add_checkout_controls' ), 99 );
        
        // Но если включен режим sidebar, скрываем это
        add_filter( 'wpc_show_controls_inline', array( $this, 'should_show_inline' ) );
        
        // Регистрируем шорткод
        add_shortcode( 'wpc_partial_checkout', array( $this, 'shortcode_partial_checkout' ) );
        
        // Обрабатываем AJAX запросы
        add_action( 'wp_ajax_wpc_get_cart_totals', array( $this, 'ajax_get_cart_totals' ) );
        add_action( 'wp_ajax_nopriv_wpc_get_cart_totals', array( $this, 'ajax_get_cart_totals' ) );
        
        // Обрабатываем оформление выбранных товаров
        add_action( 'wp_ajax_wpc_checkout_selected', array( $this, 'ajax_checkout_selected' ) );
        add_action( 'wp_ajax_nopriv_wpc_checkout_selected', array( $this, 'ajax_checkout_selected' ) );
        
        // Обрабатываем удаление выбранных товаров
        add_action( 'wp_ajax_wpc_delete_selected', array( $this, 'ajax_delete_selected' ) );
        add_action( 'wp_ajax_nopriv_wpc_delete_selected', array( $this, 'ajax_delete_selected' ) );
    }

    /**
     * Проверяем, нужно ли показывать контролы в корзине
     */
    public function should_show_inline() {
        // Если установлена опция, скрываем встроенный вывод
        $show_inline = get_option( 'wpc_show_inline_controls', '1' );
        return '1' === $show_inline;
    }

    /**
     * Подключаем CSS и JS
     */
    public function enqueue_assets() {
        if ( is_cart() ) {
            wp_enqueue_script(
                'wpc-partial-checkout',
                WPC_PLUGIN_URL . 'assets/js/partial-checkout.js',
                array( 'jquery' ),
                WPC_PLUGIN_VERSION,
                true
            );

            wp_localize_script(
                'wpc-partial-checkout',
                'wpc_vars',
                array(
                    'ajax_url' => admin_url( 'admin-ajax.php' ),
                    'nonce' => wp_create_nonce( 'wpc_nonce' ),
                )
            );

            wp_enqueue_style(
                'wpc-partial-checkout',
                WPC_PLUGIN_URL . 'assets/css/partial-checkout.css',
                array(),
                WPC_PLUGIN_VERSION
            );
        }
    }

    /**
     * Добавляем контролы после таблицы корзины
     */
    public function add_checkout_controls() {
        // Проверяем, нужно ли показывать встроенный блок
        if ( ! apply_filters( 'wpc_show_controls_inline', true ) ) {
            return;
        }

        $this->render_checkout_controls();
    }

    /**
     * Шорткод для вывода контролов в любом месте
     */
    public function shortcode_partial_checkout( $atts ) {
        if ( ! is_cart() ) {
            return '';
        }

        ob_start();
        $this->render_checkout_controls();
        return ob_get_clean();
    }

    /**
     * Рендеринг контролов (используется везде)
     */
    private function render_checkout_controls() {
        ?>
        <div class="wpc-checkout-section">
            <div class="wpc-checkout-container">
                <div class="wpc-controls">
                    <button type="button" class="button button-secondary wpc-select-all">✓ Выбрать всё</button>
                    <button type="button" class="button button-secondary wpc-unselect-all">✗ Снять выделение</button>
                    <button type="button" class="button button-secondary wpc-delete-selected" style="display: none; margin-left: 10px;">🗑️ Удалить выбранные</button>
                    <span class="wpc-counter">Выбрано: <strong>0</strong> товаров</span>
                </div>
                
                <div class="wpc-checkout-right">
                    <div class="wpc-total-box">
                        <span class="wpc-total-label">Сумма:</span>
                        <span class="wpc-total"><strong>0 ₽</strong></span>
                    </div>
                    <button type="button" class="button button-primary wpc-checkout-selected">Оформить выбранные товары</button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX: Получить итоги выбранных товаров
     */
    public function ajax_get_cart_totals() {
        check_ajax_referer( 'wpc_nonce', 'nonce' );

        $selected_keys = isset( $_POST['selected_keys'] ) ? array_map( 'sanitize_text_field', (array) $_POST['selected_keys'] ) : array();

        error_log( 'WPC: ajax_get_cart_totals - selected_keys: ' . print_r( $selected_keys, true ) );

        $total = 0;
        $count = 0;

        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( in_array( $cart_item_key, $selected_keys ) ) {
                $count++;
                
                $product = $cart_item['data'];
                $quantity = $cart_item['quantity'];
                
                if ( $product ) {
                    if ( isset( $cart_item['line_subtotal'] ) && $cart_item['line_subtotal'] > 0 ) {
                        $total += $cart_item['line_subtotal'];
                    } else {
                        $price = (float) $product->get_price();
                        $total += ( $price * $quantity );
                    }
                }
            }
        }

        wp_send_json_success( array(
            'count' => $count,
            'total' => wc_price( $total ),
        ) );
    }

    /**
     * AJAX: Оформить выбранные товары
     */
    public function ajax_checkout_selected() {
        check_ajax_referer( 'wpc_nonce', 'nonce' );

        $selected_keys = isset( $_POST['selected_keys'] ) ? array_map( 'sanitize_text_field', (array) $_POST['selected_keys'] ) : array();

        error_log( 'WPC: ajax_checkout_selected - selected_keys: ' . print_r( $selected_keys, true ) );

        if ( empty( $selected_keys ) ) {
            wp_send_json_error( array( 'message' => 'Пожалуйста, выберите товары для оформления' ) );
        }

        // Сохраняем НЕВЫБРАННЫЕ товары в сессию перед удалением
        $unselected_items = array();
        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( ! in_array( $cart_item_key, $selected_keys ) ) {
                $unselected_items[ $cart_item_key ] = array(
                    'product_id'   => $cart_item['product_id'],
                    'quantity'     => $cart_item['quantity'],
                    'variation_id' => isset( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : 0,
                    'variation'    => isset( $cart_item['variation'] ) ? $cart_item['variation'] : array(),
                );
            }
        }

        error_log( 'WPC: сохраняем в сессию: ' . print_r( $unselected_items, true ) );

        // ВАЖНО: Сохраняем в сессию (будет передано в метаданные заказа при создании)
        WC()->session->set( 'wpc_unselected_items', $unselected_items );

        // Удаляем невыбранные товары
        foreach ( $unselected_items as $cart_item_key => $cart_item ) {
            WC()->cart->remove_cart_item( $cart_item_key );
        }

        WC()->cart->calculate_totals();

        wp_send_json_success( array(
            'redirect_url' => wc_get_checkout_url(),
        ) );
    }

    /**
     * AJAX: Удалить выбранные товары из корзины
     */
    public function ajax_delete_selected() {
        check_ajax_referer( 'wpc_nonce', 'nonce' );

        $selected_keys = isset( $_POST['selected_keys'] ) ? array_map( 'sanitize_text_field', (array) $_POST['selected_keys'] ) : array();

        error_log( 'WPC: ajax_delete_selected - selected_keys: ' . print_r( $selected_keys, true ) );

        if ( empty( $selected_keys ) ) {
            wp_send_json_error( array( 'message' => 'Пожалуйста, выберите товары для удаления' ) );
        }

        // Удаляем выбранные товары
        foreach ( $selected_keys as $cart_item_key ) {
            WC()->cart->remove_cart_item( $cart_item_key );
        }

        WC()->cart->calculate_totals();

        error_log( 'WPC: Товары удалены, обновляем корзину' );

        wp_send_json_success( array(
            'message' => 'Выбранные товары удалены из корзины',
        ) );
    }
}
