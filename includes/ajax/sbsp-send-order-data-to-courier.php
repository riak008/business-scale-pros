<?php

$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';
$class_sbsp_functions = SBSP_PLUGIN_DIR . 'includes/functions/class-sbsp-functions.php';


require_once $class_sbsp_license;
require_once $class_sbsp_functions;

if (SBSP_License::license_check()) {
    add_action('wp_ajax_sbsp_get_order_data', 'sbsp_get_order_data');
    add_action('wp_ajax_nopriv_sbsp_get_order_data', 'sbsp_get_order_data');

    add_action('wp_ajax_sbsp_update_steadfast_order_data', 'sbsp_update_steadfast_order_data');
    add_action('wp_ajax_nopriv_sbsp_update_steadfast_order_data', 'sbsp_update_steadfast_order_data');
}

function sbsp_get_order_data(){
    $order_id = isset($_POST['order_id']) ? sanitize_text_field($_POST['order_id']) : '';

    if(!$order_id){
        wp_send_json_error(['error' => 'Invalid order id']);
    }

    $order = wc_get_order($order_id);

    if(!$order){
        wp_send_json_error(['error' => 'Order not found']);
    }

    $order = wc_get_order( $order_id );
    $order_data = $order->get_data();

    $items = [];
    foreach ( $order->get_items() as $item_id => $item ) {
        $product = $item->get_product();

        $items[] = [
            'name'      => $item->get_name(),
            'product_id'=> $product ? $product->get_id() : 0,
            'quantity'  => $item->get_quantity(),
            'subtotal'  => $item->get_subtotal(),
            'total'     => $item->get_total(),
        ];
    }

    $host = $_SERVER['HTTP_HOST'];  // e.g. shop.abc.com or abc.com

    $parts = explode('.', $host);

    if (count($parts) >= 2) {
        $main_domain = $parts[count($parts) - 2];
    } else {
        $main_domain = $host;
    }

    $order_data['invoice'] = $order_id . '-' . $main_domain;

    $order_data['items'] = $items;

    $billing_country = $order_data['billing']['country'];
    $billing_state_code = $order_data['billing']['state'];
    $states = WC()->countries->get_states( $billing_country );
    $billing_state_name = isset( $states[ $billing_state_code ] ) ? $states[ $billing_state_code ] : $billing_state_code;
    $order_data['billing']['state'] = $billing_state_name;

    $order_data['billing']['phone'] = SBSP_Functions::sanitize_phone_number($order_data['billing']['phone']);

    $shipping_country = $order_data['shipping']['country'];
    $shipping_state_code = $order_data['shipping']['state'];
    $shipping_states = WC()->countries->get_states( $shipping_country );
    $shipping_state_name = isset( $shipping_states[ $shipping_state_code ] ) ? $shipping_states[ $shipping_state_code ] : $shipping_state_code;
    $order_data['shipping']['state'] = $shipping_state_name;

    wp_send_json_success($order_data);
    
}

function sbsp_update_steadfast_order_data(){
    $order_id = isset($_POST['order_id']) ? sanitize_text_field($_POST['order_id']) : '';
    $data = isset($_POST['data']) ? json_decode(stripslashes($_POST['data']), true) : [];

    if(!$order_id || !$data){
        wp_send_json_error(['error' => 'Invalid order id or data']);
    }

    update_post_meta($order_id, 'sbsp_order_steadfast_data', $data);

    wp_send_json_success(['message' => 'Steadfast order data updated successfully']);
}
