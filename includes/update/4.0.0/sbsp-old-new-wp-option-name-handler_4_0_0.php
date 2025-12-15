<?php

$old_new_wp_option_names = [
    'sbsp_send_purchase_data_immediately_fb' => 'sbsp_fire_Purchase_event_immediately_fb',
    'sbsp_check_customer_courier_history_send_purchase_data_immediately_fb' => 'sbsp_check_customer_courier_history_fire_Purchase_event_immediately_fb',
    'sbsp_customer_history_success_percent_send_purchase_data_immediately_fb' => 'sbsp_customer_history_success_percent_fire_Purchase_event_immediately_fb',
    'sbsp_enable_AddToCart_funnel_checkout_fb' => 'sbsp_enable_AddToCart_event_funnel_checkout_fb',
    'sbsp_enable_InitiateCheckout_funnel_checkout_fb' => 'sbsp_enable_InitiateCheckout_event_funnel_checkout_fb',
    'sbsp_enable_order_flow_tracking_fb' => 'sbsp_enable_order_flow_events_fb',
];

foreach ( $old_new_wp_option_names as $old_option => $new_option ) {
    $value = get_option( $old_option, null );

    if ( $value !== null ) {
        update_option( $new_option, $value );

        delete_option( $old_option );

    }
}