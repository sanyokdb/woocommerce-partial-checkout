<?php
/**
 * Класс для настроек плагина
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPC_Settings {

    public function __construct() {
        // Добавляем страницу настроек в меню WooCommerce
        add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'add_settings_page' ), 999 );
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Добавляем меню в админ-панель
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            'WPC Partial Checkout',
            'Partial Checkout',
            'manage_options',
            'wpc-partial-checkout',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Регистрируем настройки
     */
    public function register_settings() {
        register_setting( 'wpc-settings-group', 'wpc_show_inline_controls' );
    }

    /**
     * Выводим страницу настроек
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1>WooCommerce Partial Checkout - Настройки</h1>
            
            <form method="post" action="options.php">
                <?php settings_fields( 'wpc-settings-group' ); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="wpc_show_inline_controls">Где показывать блок выбора товаров?</label>
                        </th>
                        <td>
                            <fieldset>
                                <legend class="screen-reader-text">
                                    <span>Расположение блока</span>
                                </legend>
                                <label>
                                    <input type="radio" name="wpc_show_inline_controls" value="1" 
                                        <?php checked( get_option( 'wpc_show_inline_controls', '1' ), '1' ); ?>>
                                    <strong>Встроенный (под таблицей товаров)</strong>
                                    <p style="margin: 5px 0 0 25px; font-size: 12px; color: #666;">
                                        Блок будет выведен под таблицей корзины по умолчанию
                                    </p>
                                </label>
                                <br><br>
                                <label>
                                    <input type="radio" name="wpc_show_inline_controls" value="0" 
                                        <?php checked( get_option( 'wpc_show_inline_controls', '1' ), '0' ); ?>>
                                    <strong>Через шорткод</strong>
                                    <p style="margin: 5px 0 0 25px; font-size: 12px; color: #666;">
                                        Используйте шорткод <code>[wpc_partial_checkout]</code> в нужном месте<br>
                                        Например, в сайдбаре или в собственном шаблоне
                                    </p>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                </table>

                <div style="margin-top: 20px; padding: 15px; background: #f5f5f5; border-radius: 5px;">
                    <h3>Справка по использованию:</h3>
                    <p><strong>Шорткод:</strong> <code>[wpc_partial_checkout]</code></p>
                    <p><strong>PHP:</strong> <code>echo do_shortcode( '[wpc_partial_checkout]' );</code></p>
                    <p style="color: #666; font-size: 12px; margin-top: 10px;">
                        Шорткод работает только на странице корзины WooCommerce.
                    </p>
                </div>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}