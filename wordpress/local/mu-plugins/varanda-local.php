<?php
/**
 * Plugin Name: Varanda — proteção de homologação local
 * Description: Impede checkout comercial e envio externo de e-mails no ambiente local.
 */
if (!defined('ABSPATH') || wp_get_environment_type() !== 'local') return;
add_filter('pre_wp_mail', static function () { return true; });
add_filter('woocommerce_available_payment_gateways', static function ($gateways) {
    return is_admin() && !wp_doing_ajax() ? $gateways : array();
}, 999);
add_filter('woocommerce_package_rates', static function () { return array(); }, 999);
add_action('woocommerce_after_checkout_validation', static function ($data, $errors) {
    $errors->add('varanda_local', 'Homologação: pedidos comerciais estão bloqueados.');
}, 999, 2);
add_action('woocommerce_store_api_checkout_update_order_from_request', static function () {
    throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('varanda_local', 'Homologação: pedidos comerciais estão bloqueados.', 403);
}, 999);
add_action('wp_body_open', static function () {
    echo '<div role="note" style="background:#fff3d6;color:#503b21;text-align:center;padding:8px 12px;font:600 13px system-ui">HOMOLOGAÇÃO LOCAL — produtos fictícios, sem pagamentos ou entregas reais.</div>';
});
