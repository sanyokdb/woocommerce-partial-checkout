<?php
/**
 * Обработчик корзины - восстанавливает невыбранные товары после оплаты
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPC_Cart_Handler {

    public function __construct() {
        // Сохраняем невыбранные товары в метаданные заказа
        add_action( 'woocommerce_checkout_create_order', array( $this, 'save_unselected_to_order' ), 10, 2 );
        
        // Восстанавливаем товары при просмотре страницы спасибо
        add_action( 'woocommerce_thankyou', array( $this, 'restore_on_thankyou_page' ), 1 );
        
        // Восстанавливаем при загрузке моей учётной записи (если вернулись позже)
        add_action( 'woocommerce_account_orders_endpoint', array( $this, 'check_restore_on_account' ), 1 );
    }

    /**
     * Сохраняем невыбранные товары при создании заказа
     */
    public function save_unselected_to_order( $order, $data ) {
        error_log( 'WPC: save_unselected_to_order called, order_id: ' . $order->get_id() );
        
        // Получаем невыбранные товары из сессии
        $unselected_items = WC()->session->get( 'wpc_unselected_items' );
        
        if ( ! empty( $unselected_items ) && is_array( $unselected_items ) ) {
            error_log( 'WPC: сохраняю невыбранные товары в заказ: ' . print_r( $unselected_items, true ) );
            
            // Сохраняем в метаданные заказа
            $order->update_meta_data( '_wpc_unselected_items', $unselected_items );
            $order->save();
            
            error_log( 'WPC: невыбранные товары сохранены в метаданные заказа' );
        }
    }

    /**
     * Восстанавливаем товары на странице спасибо
     */
    public function restore_on_thankyou_page( $order_id ) {
        if ( ! $order_id || $order_id <= 0 ) {
            error_log( 'WPC: restore_on_thankyou_page - invalid order_id: ' . $order_id );
            return;
        }

        error_log( 'WPC: restore_on_thankyou_page called, order_id: ' . $order_id );
        
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            error_log( 'WPC: заказ не найден' );
            return;
        }

        // Получаем невыбранные товары из метаданных заказа
        $unselected_items = $order->get_meta( '_wpc_unselected_items' );
        
        error_log( 'WPC: получены невыбранные товары из заказа: ' . print_r( $unselected_items, true ) );

        if ( ! empty( $unselected_items ) && is_array( $unselected_items ) ) {
            error_log( 'WPC: начинаю восстанавливать ' . count( $unselected_items ) . ' товаров' );
            
            foreach ( $unselected_items as $cart_item_key => $cart_item ) {
                try {
                    $product_id = $cart_item['product_id'];
                    $quantity = $cart_item['quantity'];
                    $variation_id = isset( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : 0;
                    $variation = isset( $cart_item['variation'] ) ? $cart_item['variation'] : array();

                    error_log( 'WPC: добавляю товар - product_id: ' . $product_id . ', quantity: ' . $quantity );
                    
                    WC()->cart->add_to_cart(
                        $product_id,
                        $quantity,
                        $variation_id,
                        $variation
                    );
                    
                    error_log( 'WPC: товар успешно добавлен' );
                } catch ( Exception $e ) {
                    error_log( 'WPC: ошибка при добавлении товара: ' . $e->getMessage() );
                }
            }

            // Рассчитываем итоги
            WC()->cart->calculate_totals();
            error_log( 'WPC: итоги рассчитаны' );

            // Удаляем данные из заказа (чтобы не восстанавливать повторно)
            $order->delete_meta_data( '_wpc_unselected_items' );
            $order->save();
            error_log( 'WPC: метаданные удалены из заказа' );
        } else {
            error_log( 'WPC: нет невыбранных товаров для восстановления' );
        }
    }

    /**
     * Проверяем восстановление при заходе в аккаунт
     */
    public function check_restore_on_account() {
        error_log( 'WPC: check_restore_on_account called' );
        
        // Получаем последний заказ текущего пользователя
        $user_id = get_current_user_id();
        if ( $user_id <= 0 ) {
            return;
        }

        $orders = wc_get_orders( array(
            'customer_id' => $user_id,
            'limit'       => 1,
            'orderby'     => 'date',
            'order'       => 'DESC',
        ) );

        if ( empty( $orders ) ) {
            return;
        }

        $last_order = $orders[0];
        error_log( 'WPC: проверяю последний заказ - order_id: ' . $last_order->get_id() );

        // Проверяем, есть ли невыбранные товары
        $unselected_items = $last_order->get_meta( '_wpc_unselected_items' );
        if ( ! empty( $unselected_items ) && is_array( $unselected_items ) ) {
            // Восстанавливаем товары
            $this->restore_on_thankyou_page( $last_order->get_id() );
        }
    }
}