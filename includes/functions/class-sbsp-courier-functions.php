<?php

$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';

require_once $class_sbsp_license;

class SBSP_Courier_Functions {
    public static function get_customer_courier_history_from_api($phone_number) {
        $phone_number = SBSP_Functions::sanitize_phone_number($phone_number);
        if (strlen($phone_number) != 11) {
            return ['error' => 'Invalid phone number'];
        }
    
        $api_url = 'https://bsp.startup-bd.com/api/sbsp-courier-history';
        if (empty($api_url)) {
            return ['error' => 'API URL not configured'];
        }
    
        $access_token = get_option('sbsp_access_token');
        if (empty($access_token)) {
            return ['error' => 'Access token not configured'];
        }
    
        $body = json_encode(['phone' => $phone_number]);
    
        $response = wp_remote_post($api_url, [
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $access_token,
            ],
            'body'    => $body,
            'timeout' => 20,
            'sslverify' => false,
        ]);
    
        if (is_wp_error($response)) {
            return ['error' => 'Request failed', 'message' => $response->get_error_message()];
        }
    
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
    
        $data = json_decode($body, true);
    
        if ($status_code !== 200) {
            return [
                'error' => 'API Error',
                'status' => $status_code,
                'response' => $data ?: $body
            ];
        }

        $data = SBSP_Functions::remove1dIfAnyNull($data);
    
        return $data ?: ['error' => 'Empty response from API'];
    }

    public static function get_update_customer_courier_history_from_db_api($phone_number) {

        $phone_number = SBSP_Functions::sanitize_phone_number($phone_number);

        if(!$phone_number || strlen($phone_number) != 11){
            return null;
        }

        $customer_data = SBSP_Functions::get_customer_data_from_db('phone_number', $phone_number);
        $courier_history = null;
        $courier_history_last_update_time = null;
        
        if($customer_data){
            $courier_history = json_decode($customer_data->data_courier_history, true);
            $courier_history = SBSP_Functions::remove1dIfAnyNull($courier_history);
            $courier_history_last_update_time = $customer_data->data_courier_history_last_update_time;
        }

        $update_courier_history = false;
        
        if(!$customer_data){
            $courier_history = self::get_customer_courier_history_from_api($phone_number);
            if($courier_history && !isset($courier_history['error'])){
                global $wpdb;

                $table_name = $wpdb->prefix . 'sbsp_customers_data';

                $wpdb->insert(
                    $table_name,
                    [
                        'data_type'  => 'phone_number',
                        'data_value' => $phone_number,
                        'data_courier_history' => json_encode($courier_history),
                        'data_courier_history_last_update_time' => current_time('mysql'),
                    ],
                    [
                        '%s',
                        '%s',
                        '%s',
                        '%s',
                    ]
                );
            }
        }elseif($customer_data && !$courier_history){
            $update_courier_history = true;
        }else{
            $last_update_timestamp = strtotime($courier_history_last_update_time);
            $current_timestamp = current_time('timestamp'); // WP function returns Unix timestamp in WP timezone

            if (($current_timestamp - $last_update_timestamp) < 24 * 60 * 60 ) {
                if(!isset($courier_history['steadfast']) || !isset($courier_history['pathao']) || !isset($courier_history['redx'])){
                    if(($current_timestamp - $last_update_timestamp) > 10 * 60){
                        $update_courier_history = true;
                    }
                }
            } else {
                $update_courier_history = true;
            }

        }

        if($update_courier_history){

            if(!is_array($courier_history)){
                $courier_history = [];
            }

            $courier_history = self::get_customer_courier_history_from_api($phone_number);

            if ($courier_history && !isset($courier_history['error'])) {
                global $wpdb;
                $table_name = $wpdb->prefix . 'sbsp_customers_data';

                $wpdb->update(
                    $table_name,
                    [
                        'data_courier_history' => json_encode($courier_history),
                        'data_courier_history_last_update_time' => current_time('mysql'),
                    ],
                    [
                        'data_type' => 'phone_number',
                        'data_value' => $phone_number,
                    ],
                    [
                        '%s',
                        '%s',
                    ],
                    [
                        '%s',
                        '%s',
                    ]
                );
            }
        }

        return $courier_history;
    }

    public static function get_update_customer_courier_history_percent_from_db_api($phone_number) {

        $phone_number = SBSP_Functions::sanitize_phone_number($phone_number);

        if(!$phone_number || strlen($phone_number) != 11 || substr($phone_number, 0, 2) !== '01'){
            return null;
        }

        $courier_history_data = self::get_update_customer_courier_history_from_db_api($phone_number);

        if(!$courier_history_data){
            return null;
        }

        $total_success = 0;
        $total_cancel = 0;
        $total_order = 0;

        foreach($courier_history_data as $history){
            if(isset($history['success'])){
                $total_success += $history['success'];
            }
            if(isset($history['cancel'])){
                $total_cancel += $history['cancel'];
            }
            if(isset($history['total'])){
                $total_order += $history['total'];
            }
        }

        $success_percent = ($total_order > 0) ? ($total_success / $total_order) * 100 : 0;
        $cancel_percent = ($total_order > 0) ? ($total_cancel / $total_order) * 100 : 0;

        return [
            'total_order' => $total_order,
            'total_success' => $total_success,
            'total_cancel' => $total_cancel,
            'success_percent' => $success_percent,
            'cancel_percent' => $cancel_percent,
        ];
    }

    public static function get_customer_courier_history_from_db($phone_number) {

        $phone_number = SBSP_Functions::sanitize_phone_number($phone_number);

        if(!$phone_number || strlen($phone_number) != 11 || substr($phone_number, 0, 2) !== '01'){
            return null;
        }

        $customer_data = SBSP_Functions::get_customer_data_from_db('phone_number', $phone_number);
        
        if(!$customer_data){
            return null;
        }

        $courier_history = $customer_data->data_courier_history;

        $courier_history = json_decode($courier_history, true);

        if(!is_array($courier_history)){
            return null;
        }

        $courier_history = SBSP_Functions::remove1dIfAnyNull($courier_history);

        if(!$courier_history || !is_array($courier_history)){
            return null;
        }

        return $courier_history;
    }

    public static function get_customer_courier_history_percent_from_db($phone_number) {

        $phone_number = SBSP_Functions::sanitize_phone_number($phone_number);

        if(!$phone_number || strlen($phone_number) != 11 || substr($phone_number, 0, 2) !== '01'){
            return null;
        }

        $customer_data = SBSP_Functions::get_customer_data_from_db('phone_number',$phone_number);

        if(!$customer_data){
            return null;
        }

        if(!isset($customer_data->data_courier_history)){
            return null;
        }

        $courier_history = json_decode($customer_data->data_courier_history, true);
        $courier_history_last_update_time = strtotime($customer_data->data_courier_history_last_update_time);

        if(!$courier_history || !is_array($courier_history)){
            return null;
        }

        $courier_history = SBSP_Functions::remove1dIfAnyNull($courier_history);

        if(!$courier_history || !is_array($courier_history)){
            return null;
        }

        $total_success = 0;
        $total_cancel = 0;
        $total_order = 0;
        $update_courier_history = false;

        if(time() - $courier_history_last_update_time > 2*24*60*60 || (count($courier_history) < 3 && time() - $courier_history_last_update_time >10*60)){
            $update_courier_history = true;
        }

        foreach($courier_history as $history){
            if(isset($history['success'])){
                $total_success += $history['success'];
            }
            if(isset($history['cancel'])){
                $total_cancel += $history['cancel'];
            }
            if(isset($history['total'])){
                $total_order += $history['total'];
            }
        }

        $success_percent = ($total_order > 0) ? ($total_success / $total_order) * 100 : 0;
        $cancel_percent = ($total_order > 0) ? ($total_cancel / $total_order) * 100 : 0;

        return [
            'total_order' => $total_order,
            'total_success' => $total_success,
            'total_cancel' => $total_cancel,
            'success_percent' => $success_percent,
            'cancel_percent' => $cancel_percent,
            'update_courier_history' => $update_courier_history,
        ];
    }

}