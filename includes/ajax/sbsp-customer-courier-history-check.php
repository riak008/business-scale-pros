<?php

$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';
$class_sbsp_functions = SBSP_PLUGIN_DIR . 'includes/functions/class-sbsp-functions.php';
$class_sbsp_courier_functions = SBSP_PLUGIN_DIR . 'includes/functions/class-sbsp-courier-functions.php';

require_once $class_sbsp_license;
require_once $class_sbsp_functions;
require_once $class_sbsp_courier_functions;

if (sbsp_License::license_check()) {
    add_action('wp_ajax_sbsp_customer_courier_history_percent_check', 'sbsp_customer_courier_history_percent_check');
    add_action('wp_ajax_nopriv_sbsp_customer_courier_history_percent_check', 'sbsp_customer_courier_history_percent_check');
}

function sbsp_customer_courier_history_percent_check() {
    check_ajax_referer('sbsp_customer_courier_history_check_secure_nonce');

    $phone_number = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';

    $phone_number = SBSP_Functions::sanitize_phone_number($phone_number);

    if(!$phone_number || strlen($phone_number) != 11 || substr($phone_number, 0, 2) !== '01'){
        wp_send_json_error('Invalid phone number');
    }

    $courier_history_percent = SBSP_Courier_Functions::get_customer_courier_history_percent_from_db($phone_number);

    if($courier_history_percent){
        wp_send_json_success($courier_history_percent);
    } else {
        wp_send_json_error('No data found');
    }
}

if (SBSP_License::license_check()) {
    add_action('wp_ajax_sbsp_save_customer_courier_history_data', 'sbsp_save_customer_courier_history_data');
    add_action('wp_ajax_nopriv_sbsp_save_customer_courier_history_data', 'sbsp_save_customer_courier_history_data');
}

function sbsp_save_customer_courier_history_data() {
    check_ajax_referer('sbsp_save_customer_courier_history_data_secure_nonce');

    $phone_number = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $courier_history_data = isset($_POST['courier_history_data']) ? sanitize_text_field($_POST['courier_history_data']) : '';

    $phone_number = SBSP_Functions::sanitize_phone_number($phone_number);
    $courier_history_data = json_decode(stripcslashes($courier_history_data), true);


    if(!$phone_number || strlen($phone_number) != 11 || substr($phone_number, 0, 2) !== '01'){
        wp_send_json_error('Invalid phone number for phone ' . $phone_number);
    }

    $courier_history_data = SBSP_Functions::remove1dIfAnyNull($courier_history_data);

    if(!$courier_history_data || !is_array($courier_history_data)){
        wp_send_json_error('Invalid courier history data for phone ' . $phone_number);
    }

    $courier_history_data = json_encode($courier_history_data);

    $result = SBSP_Functions::save_customer_courier_history_data($phone_number, $courier_history_data);

    if($result){
        wp_send_json_success('WP: Customer courier history data saved successfully for phone ' . $phone_number);
    } else {
        wp_send_json_error('WP:Failed to save customer courier history data for phone ' . $phone_number);
    }
}