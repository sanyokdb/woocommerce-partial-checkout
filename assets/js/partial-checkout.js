jQuery(function($) {
    'use strict';

    var initialized = false;

    $(document).ready(function() {
        console.log('WPC: Document ready');
        setTimeout(initPartialCheckout, 500);
    });

    $(document).on('updated_cart_totals', function() {
        console.log('WPC: Cart updated');
        setTimeout(initPartialCheckout, 300);
    });

    function initPartialCheckout() {
        try {
            addCheckboxesToCartItems();
            var checkboxCount = $('.wpc-item-checkbox').length;
            console.log('WPC: Found checkboxes:', checkboxCount);
            
            if (checkboxCount === 0) {
                setTimeout(initPartialCheckout, 1000);
                return;
            }
            
            if (!initialized) {
                initEvents();
                initialized = true;
            }
            
            updateCounter();
        } catch (e) {
            console.error('WPC: Error:', e);
        }
    }

    function addCheckboxesToCartItems() {
        var cartTable = $('.woocommerce-cart-form').find('table.shop_table');
        
        if (cartTable.length === 0) return;

        var rows = cartTable.find('tbody tr');
        var cartItemIndex = 0;
        
        rows.each(function() {
            var $row = $(this);
            
            if ($row.find('td.actions, td.coupon').length > 0) return;
            if ($row.find('.wpc-item-checkbox').length > 0) return;

            var removeLink = $row.find('a.remove');
            var cartItemKey = null;
            
            if (removeLink.length > 0) {
                cartItemKey = removeLink.data('cart_item_key') || 
                              removeLink.attr('data-cart_item_key') ||
                              removeLink.data('cart-item-key') ||
                              removeLink.attr('data-cart-item-key');
                
                if (!cartItemKey) {
                    var href = removeLink.attr('href');
                    if (href && href.includes('remove_item')) {
                        var match = href.match(/cart_item_key=([^&]+)/);
                        if (match && match[1]) {
                            cartItemKey = match[1];
                        }
                    }
                }
            }

            if (!cartItemKey) {
                var cartInput = $row.find('input[name^="cart["]');
                if (cartInput.length > 0) {
                    var name = cartInput.attr('name');
                    var match = name.match(/cart\[([^\]]+)\]/);
                    if (match && match[1]) {
                        cartItemKey = match[1];
                    }
                }
            }

            if (!cartItemKey) {
                cartItemKey = 'wpc_item_' + cartItemIndex;
            }

            if (cartItemKey) {
                var firstCell = $row.find('td').first();
                var checkbox = '<input type="checkbox" class="wpc-item-checkbox" data-cart-key="' + cartItemKey + '" checked style="margin-right: 0; cursor: pointer; width: 18px; height: 18px; vertical-align: middle;">';
                firstCell.prepend(checkbox);
                cartItemIndex++;
            }
        });
    }

    function initEvents() {
        $(document).on('change', '.wpc-item-checkbox', function() {
            updateCounter();
        });

        $(document).on('click', '.wpc-select-all', function(e) {
            e.preventDefault();
            $('.wpc-item-checkbox').prop('checked', true);
            updateCounter();
        });

        $(document).on('click', '.wpc-unselect-all', function(e) {
            e.preventDefault();
            $('.wpc-item-checkbox').prop('checked', false);
            updateCounter();
        });

        $(document).on('click', '.wpc-delete-selected', function(e) {
            e.preventDefault();
            deleteSelected();
        });

        $(document).on('click', '.wpc-checkout-selected', function(e) {
            e.preventDefault();
            checkoutSelected();
        });
    }

    function updateCounter() {
        var checked = $('.wpc-item-checkbox:checked').length;
        var total = $('.wpc-item-checkbox').length;
        
        $('.wpc-counter strong').text(checked);

        if (checked === 0) {
            $('.wpc-checkout-selected').prop('disabled', true).css('opacity', '0.6');
            $('.wpc-delete-selected').hide();
            $('.wpc-total strong').html('0 ₽');
        } else {
            $('.wpc-checkout-selected').prop('disabled', false).css('opacity', '1');
            $('.wpc-delete-selected').show();
            updateTotals();
        }
    }

    function updateTotals() {
        var selectedKeys = getSelectedKeys();

        if (selectedKeys.length === 0) {
            $('.wpc-total strong').html('0 ₽');
            return;
        }

        $.ajax({
            url: wpc_vars.ajax_url,
            type: 'POST',
            data: {
                action: 'wpc_get_cart_totals',
                nonce: wpc_vars.nonce,
                selected_keys: selectedKeys,
            },
            success: function(response) {
                if (response.success) {
                    $('.wpc-total strong').html(response.data.total);
                }
            }
        });
    }

    function getSelectedKeys() {
        var keys = [];
        $('.wpc-item-checkbox:checked').each(function() {
            keys.push($(this).data('cart-key'));
        });
        return keys;
    }

    function deleteSelected() {
        var selectedKeys = getSelectedKeys();

        if (selectedKeys.length === 0) {
            alert('Пожалуйста, выберите товары для удаления');
            return;
        }

        if (!confirm('Вы уверены, что хотите удалить выбранные товары?')) {
            return;
        }

        var $btn = $('.wpc-delete-selected');
        var originalText = $btn.text();
        $btn.prop('disabled', true).text('Удаление...');

        $.ajax({
            url: wpc_vars.ajax_url,
            type: 'POST',
            data: {
                action: 'wpc_delete_selected',
                nonce: wpc_vars.nonce,
                selected_keys: selectedKeys,
            },
            success: function(response) {
                if (response.success) {
                    // Перезагружаем страницу корзины
                    location.reload();
                } else {
                    alert(response.data.message || 'Произошла ошибка при удалении товаров');
                    $btn.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                alert('Ошибка при удалении товаров.');
                $btn.prop('disabled', false).text(originalText);
            }
        });
    }

    function checkoutSelected() {
        var selectedKeys = getSelectedKeys();

        if (selectedKeys.length === 0) {
            alert('Пожалуйста, выберите товары для оформления');
            return;
        }

        var $btn = $('.wpc-checkout-selected');
        $btn.prop('disabled', true).text('Загрузка...');

        $.ajax({
            url: wpc_vars.ajax_url,
            type: 'POST',
            data: {
                action: 'wpc_checkout_selected',
                nonce: wpc_vars.nonce,
                selected_keys: selectedKeys,
            },
            success: function(response) {
                if (response.success) {
                    window.location.href = response.data.redirect_url;
                } else {
                    alert(response.data.message || 'Произошла ошибка');
                    $btn.prop('disabled', false).text('Оформить выбранные товары');
                }
            },
            error: function() {
                alert('Ошибка при оформлении заказа.');
                $btn.prop('disabled', false).text('Оформить выбранные товары');
            }
        });
    }
});
