<?php

$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';
$class_sbsp_functions = SBSP_PLUGIN_DIR . 'includes/functions/class-sbsp-functions.php';
$class_sbsp_fb_functions = SBSP_PLUGIN_DIR . 'includes/functions/class-sbsp-fb-functions.php';
$class_sbsp_fb_capi = SBSP_PLUGIN_DIR . 'includes/platforms/class-sbsp-fb-capi.php';
$class_sbsp_courier_functions = SBSP_PLUGIN_DIR . 'includes/functions/class-sbsp-courier-functions.php';

require_once $class_sbsp_license;
require_once $class_sbsp_functions;
require_once $class_sbsp_fb_functions;
require_once $class_sbsp_fb_capi;
require_once $class_sbsp_courier_functions;

class SBSP_FB_Events{
    public static function fb_PageView_event(){

        if ( !SBSP_License::license_check() ) {
            return;
        }

        $user_data = [];
        $custom_data = [];

        if (is_user_logged_in()) {
            $user_data = SBSP_FB_Functions::get_hashed_user_data_fb();
        }

        $user_data = SBSP_FB_Functions::get_http_client_data_fb($user_data);

        $result = SBSP_FB_CAPI::send_event( 'PageView', $custom_data, $user_data );

        return $result;
    }

    public static function fb_ViewContent_event($product){

        if ( !SBSP_License::license_check() ) {
            return;
        }

        if ( ! $product ) {
            return;
        }

        $user_data = [];

        $custom_data = [
            'content_type' => 'product',
            'content_ids' => [ $product->get_id() ],
            'content_name' => $product->get_name(),
            'currency' => SBSP_Functions::get_currency_code(),
            'value' => $product->get_price(),
            'contents' => [
                [
                    'id' => $product->get_id(),
                    'quantity' => 1,
                ]
            ]
        ];
        
        if (is_user_logged_in()) {
            $user_data = SBSP_FB_Functions::get_hashed_user_data_fb();
        }
    
        $user_data = SBSP_FB_Functions::get_http_client_data_fb($user_data);
    
        $result = SBSP_FB_CAPI::send_event( 'ViewContent', $custom_data, $user_data );

        return $result;
    }

    public static function fb_AddToCart_event($cart_item_key = null){

        if ( !SBSP_License::license_check() ) {
            return;
        }

        if(!$cart_item_key){
            return;
        }

        $cart = WC()->cart->get_cart();
        $product_id = $cart[$cart_item_key]['product_id'];

        $product = wc_get_product( $product_id );

        if ( ! $product ) {
            return;
        }

        $quantity = $cart[$cart_item_key]['quantity'];

        $user_data = [];

        $custom_data = [
            'content_type' => 'product',
            'content_ids' => [ $product->get_id() ],
            'content_name' => $product->get_name(),
            'currency' => SBSP_Functions::get_currency_code(),
            'value' => $product->get_price() * $quantity,
            'contents' => [
                [
                    'id' => $product->get_id(),
                    'quantity' => $quantity,
                ]
            ]
        ];
    
        if (is_user_logged_in()) {
        $user_data = SBSP_FB_Functions::get_hashed_user_data_fb();
        }
    
        $user_data = SBSP_FB_Functions::get_http_client_data_fb($user_data);
    
        $result = SBSP_FB_CAPI::send_event( 'AddToCart', $custom_data, $user_data );

        return $result;
    }

    public static function fb_InitiateCheckout_event(){

        if ( !SBSP_License::license_check() ) {
            return;
        }

        $user_data = [];

        $custom_data = [
            'currency' => SBSP_Functions::get_currency_code(),
            'value' => 0,
            'contents' => [],
        ];

        $cart_items = WC()->cart->get_cart();
        $contents = [];
        $content_ids = [];
        $num_items = 0;

        foreach ( $cart_items as $cart_item ) {
            $product = $cart_item['data'];
            $contents[] = [
                'id' => $product->get_id(),
                'quantity' => $cart_item['quantity'],
                // 'price' => $product->get_price(),
            ];
            $content_ids[] = $product->get_id();
            $num_items += $cart_item['quantity'];
        }

        $custom_data['contents'] = $contents;
        $custom_data['content_ids'] = $content_ids;

        $custom_data['num_items'] = $num_items;
        $custom_data['value'] = WC()->cart->get_total('edit');

        if (is_user_logged_in()) {
            $user_data = SBSP_FB_Functions::get_hashed_user_data_fb();
        }

        $user_data = SBSP_FB_Functions::get_http_client_data_fb($user_data);

        $result = SBSP_FB_CAPI::send_event( 'InitiateCheckout', $custom_data, $user_data );

        return $result;
    }

    public static function fb_Purchase_event($order_id){

        if ( !SBSP_License::license_check() ) {
            return;
        }

        if(!$order_id){
            return;
        }

        $order = wc_get_order($order_id);

        if(!$order){
            return;
        }

        $contents = [];
        $content_ids = [];
        $num_items = 0;
      
        foreach ( $order->get_items() as $item_id => $item ) {
      
          $num_items += $item->get_quantity();
      
          $product = $item->get_product();
      
          if ( ! $product ) {
              continue;
          }
      
          $contents[] = [
              'id' => $product->get_id(),
              'quantity' => $item->get_quantity(),
              // 'price' => $product->get_price(),
          ];
      
          $content_ids[] = $product->get_id();
        }
      
        $custom_data = [
            'content_type' => 'product',
            'currency' => SBSP_Functions::get_currency_code(),
            'value' => $order->get_total(),
          //   'order_id' => $order_id,
            'contents' => $contents,
            'num_items' => $num_items,
            'content_ids' => $content_ids,
        ];
      
        $user_data = [];
      
        $customer_id = $order->get_customer_id();
        if($customer_id){
          $user_data = SBSP_FB_Functions::get_hashed_user_data_fb($customer_id, $user_data);
        }
      
        $user_data = SBSP_FB_Functions::get_hashed_order_user_data_fb($order_id, $user_data);
      
        $user_data = SBSP_FB_Functions::get_http_client_data_fb($user_data);
      
        $results = SBSP_FB_CAPI::send_event( 'Purchase', $custom_data, $user_data/*, $fb_cookie*/ );
      
        if (!empty($results) && is_array($results)) {
      
          foreach ($results as $index => $result) {
              $results[$index]['sent_count'] = 1;
          }
      
          update_post_meta( $order_id, 'sbsp_purchase_event_results_fb', $results );
        }

        return $results;
    }

    public static function fb_order_flow_event($order_id, $event_name){

        if ( !SBSP_License::license_check() ) {
            return;
        }

        if(!$order_id){
            return;
        }

        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            return;
        }

        $contents = [];
        $content_ids = [];
        $num_items = 0;

        foreach ( $order->get_items() as $item_id => $item ) {

            $num_items += $item->get_quantity();

            $product = $item->get_product();

            if ( ! $product ) {
                continue;
            }

            $contents[] = [
                'id' => $product->get_id(),
                'quantity' => $item->get_quantity(),
                // 'price' => $product->get_price(),
            ];

            $content_ids[] = $product->get_id();
        }

        $custom_data = [
            'content_type' => 'product',
            'currency' => SBSP_Functions::get_currency_code(),
            'value' => $order->get_total(),
            // 'order_id' => $order_id,
            'contents' => $contents,
            'num_items' => $num_items,
            'content_ids' => $content_ids,
        ];

        // $user_data = [
        //     'fn' => hash('sha256', $order->get_billing_first_name()),
        //     // 'ph' => hash('sha256', $order->get_billing_phone()),
        //     // 'em' => hash('sha256', $order->get_billing_email()),
        // ];

        // if($order->get_billing_phone()){
        //     $user_data['ph'] = hash('sha256', $order->get_billing_phone());
        // }

        // if($order->get_billing_email()){
        //     $user_data['em'] = hash('sha256', $order->get_billing_email());
        // }

        // if (is_user_logged_in()) {
        //     $customer_id = $order->get_customer_id();
        //     if($customer_id){
        //         $user_data = SBSP_FB_Functions::get_hashed_user_data_fb($customer_id, $user_data);
        //     }
        // }

        $user_data = [];

        $customer_id = $order->get_customer_id();
        if($customer_id){
            $user_data = SBSP_FB_Functions::get_hashed_user_data_fb($customer_id, $user_data);
        }

        $user_data = SBSP_FB_Functions::get_hashed_order_user_data_fb($order_id, $user_data);

        $results = SBSP_FB_CAPI::send_order_flow_event( $event_name, $custom_data, $user_data, $order );

        if(!empty($results) && is_array($results) && $event_name === 'Purchase'){
            $existing_results = get_post_meta( $order_id, 'sbsp_purchase_event_results_fb', true );

            if(empty($existing_results)){
                $existing_results = get_post_meta( $order_id, 'sbsp_purchase_event_results', true );
            }

            if(empty($existing_results)){
                $existing_results = get_post_meta( $order_id, 'sapi_purchase_event_results', true );
            }

            $sent_count = 1;
            if(!empty($existing_results) && is_array($existing_results)){
                foreach ($existing_results as $index => $result) {
                    if(isset($result['sent_count'])){
                        $sent_count = $result['sent_count']+1;
                        break;
                    }
                }
            }

            if(!empty($results) && is_array($results)){
                foreach ($results as $index => $result) {
                    $results[$index]['sent_count'] = $sent_count;
                }

                update_post_meta( $order_id, 'sbsp_purchase_event_results_fb', $results );
            }

        }

        return $results;
    }

}