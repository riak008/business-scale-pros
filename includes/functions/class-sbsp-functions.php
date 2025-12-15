<?php

class SBSP_Functions {
    public static function check_cron_ajax_rest(){
        if(
            defined('DOING_CRON') ||
            wp_doing_ajax() ||
            defined('DOING_AJAX') ||
            defined('DOING_REST')){
                return true;
            }
    
        return false;
    }
    
    public static function check_preview(){
        if( is_preview() || isset( $_GET['elementor-preview'] ) || isset($_GET['wp_scrape_key']) ) {
            return true;
        }
    
        return false;
    }

    public static function get_phone_country_code(){
        $store_country = WC()->countries->get_base_country();

        $country_code_list = [
            'BD' => '+88',
            'IN' => '+91',
            'PK' => '+92',
        ];

        if(array_key_exists($store_country, $country_code_list)){
            return $country_code_list[$store_country];
        }

        return '+88';
    }

    public static function get_customer_data_from_db($data_type = null, $data_value = null){
        if(!$data_type || !$data_value){
            return false;
        }

        global $wpdb;

        $table_name = $wpdb->prefix . 'sbsp_customers_data';

        $sql = $wpdb->prepare("SELECT * FROM $table_name WHERE data_type = %s AND data_value = %s", $data_type, $data_value);
        $result = $wpdb->get_row($sql);

        return $result;
    }

    public static function get_customer_access_class($row){
        if( $row && is_object($row) && $row->data_access === 'blocked'){
            return 'sbsp-customer-access-blocked';
        }else{
            return 'sbsp-customer-access-allowed';
        }
    }

    public static function sanitize_phone_number($phone){
        $phone = preg_replace('/[^0-9]/', '', $phone); // Remove all except numbers
        $phone = preg_replace('/^\+?88/', '', $phone); // Remove +88 or 88
        $phone = preg_replace('/^\++/', '', $phone);    // Remove + if still at start

        return $phone;
    }

    public static function get_currency_code(){
        if ( function_exists( 'get_woocommerce_currency' ) ) {
            return get_woocommerce_currency();
        } else {
            return 'BDT';
        }
    }

    public static function save_customer_courier_history_data($phone_number, $courier_history_data) {
        $phone_number = SBSP_Functions::sanitize_phone_number($phone_number);
        if(!$phone_number || strlen($phone_number) != 11 || substr($phone_number, 0, 2) !== '01'){
            return false;
        }

        

        global $wpdb;

        $table_name = $wpdb->prefix . 'sbsp_customers_data';

        // Check if record already exists
        $existing = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE data_type = %s AND data_value = %s",
                'phone_number',
                $phone_number
            )
        );

        if ($existing) {
            $sql = $wpdb->prepare("UPDATE $table_name SET data_courier_history = %s, data_courier_history_last_update_time = %s WHERE data_type = %s AND data_value = %s", $courier_history_data, current_time('mysql'), 'phone_number', $phone_number);
            $result = $wpdb->query($sql);
        } else {
            $result = $wpdb->insert(
                $table_name,
                array(
                    'data_type'  => 'phone_number',
                    'data_value' => $phone_number,
                    'data_courier_history' => $courier_history_data,
                    'data_courier_history_last_update_time' => current_time('mysql'),
                ),
                array('%s', '%s', '%s', '%s')
            );
        }

        return $result;

    }

    public static function remove1dIfAnyNull(array $array2d): array {
        if(!is_array($array2d)){
            return $array2d;
        }
        
        foreach ($array2d as $row) {
            if (!is_array($row)) {
                return $array2d;
            }
        }
        
        return array_filter($array2d, function($row) {
            foreach ($row as $value) {
                if (is_null($value)) {
                    return false;
                }
            }
            return true;
        });
    }  
    
}