jQuery(function($) {
    'use strict';

    console.log('WPC Checkout: скрипт загружен');

    // Инициализация при загрузке
    $(document).ready(function() {
        initCheckoutPartial();
    });

    function initCheckoutPartial() {
        console.log('WPC Checkout: initCheckoutPartial');

        // Кнопка "Выбрать всё"
        $(document).on('click', '.wpc-checkout-select-all-btn', function(e) {
            e.preventDefault();
            console.log('WPC Checkout: нажата кнопка "Выбрать всё"');
            $('.wpc-checkout-item-checkbox').prop('checked', true);
            updateCheckoutTotal();
        });

        // Кнопка "Снять выделение"
        $(document).on('click', '.wpc-checkout-unselect-all-btn', function(e) {
            e.preventDefault();
            console.log('WPC Checkout: нажата кнопка "Снять выделение"');
            $('.wpc-checkout-item-checkbox').prop('checked', false);
            updateCheckoutTotal();
        });

        // Изменение чекбокса товара
        $(document).on('change', '.wpc-checkout-item-checkbox', function() {
            console.log('WPC Checkout: чекбокс изменился');
            updateCheckoutTotal();
        });

        // При нажатии на кнопку "Оформить заказ"
        $(document).on('click', 'button[name="woocommerce_checkout_place_order"], .checkout_place_order .button', function(e) {
            console.log('WPC Checkout: нажата кнопка размещения заказа');
            
            // Получаем выбранные товары
            var selectedKeys = getCheckoutSelectedKeys();
            
            if (selectedKeys.length === 0) {
                e.preventDefault();
                alert('Пожалуйста, выберите хотя бы один товар');
                return false;
            }

            // Отправляем AJAX запрос
            updateCheckoutItems(selectedKeys);
        });

        console.log('WPC Checkout: события инициализированы');
    }

    /**
     * Обновить итог на checkout
     */
    function updateCheckoutTotal() {
        var selectedKeys = getCheckoutSelectedKeys();
        var total = 0;

        console.log('WPC Checkout: updateCheckoutTotal, выбранные ключи:', selectedKeys);

        // Рассчитываем сумму выбранных товаров
        $('.wpc-checkout-item').each(function() {
            var $row = $(this);
            var key = $row.data('cart-key');
            var $checkbox = $row.find('.wpc-checkout-item-checkbox');

            if ($checkbox.is(':checked')) {
                // Получаем стоимость из последней ячейки
                var totalText = $row.find('.wpc-col-total strong').text();
                // Извлекаем число из строки вида "1 000 ₽"
                var amount = parseFloat(totalText.replace(/[^\d.,]/g, '').replace(',', '.'));
                if (!isNaN(amount)) {
                    total += amount;
                }
            }
        });

        console.log('WPC Checkout: итоговая сумма:', total);

        // Обновляем отображение суммы
        // Найдём элемент с суммой заказа и обновим его
        var subtotalElement = $('strong.woocommerce-Price-amount');
        if (subtotalElement.length > 0) {
            // Не обновляем напрямую, оставим это WooCommerce
        }
    }

    /**
     * Получить выбранные ключи
     */
    function getCheckoutSelectedKeys() {
        var keys = [];
        $('.wpc-checkout-item-checkbox:checked').each(function() {
            keys.push($(this).data('cart-key'));
        });
        return keys;
    }

    /**
     * Обновить товары в checkout
     */
    function updateCheckoutItems(selectedKeys) {
        console.log('WPC Checkout: updateCheckoutItems, ключи:', selectedKeys);

        $.ajax({
            url: wpc_checkout_vars.ajax_url,
            type: 'POST',
            data: {
                action: 'wpc_update_checkout_items',
                nonce: wpc_checkout_vars.nonce,
                selected_keys: selectedKeys,
            },
            success: function(response) {
                console.log('WPC Checkout: успех, ответ:', response);
                
                if (response.success) {
                    // Обновляем страницу checkout через WooCommerce
                    $('body').trigger('update_checkout');
                } else {
                    console.error('WPC Checkout: ошибка в ответе:', response);
                }
            },
            error: function(xhr, status, error) {
                console.error('WPC Checkout: AJAX ошибка:', error);
            }
        });
    }
});