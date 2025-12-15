<?php
/*
Plugin Name: Business Scale Pro
Plugin URI: https://startup-bd.com/
Description: Business Scale Pro is a plugin to give power to your e-commerce business.
Version: 4.0.1
Author: Startup BD
Author URI: https://startup-bd.com/
License: Private
License description: এই প্লাগিনটির কোড পড়া, ব্যবহার করা, কপি করা, প্রকাশ করা বা অন্য যেকোনো উপায়ে ব্যবহার করা সম্পূর্ণ নিষিদ্ধ।
License URI: https://startup-bd.com/
Text Domain: sbsp
*/

if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly.
}

// Define constants
define('SBSP_VERSION', '4.0.1');
define('SBSP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SBSP_PLUGIN_URL', plugin_dir_url(__FILE__));

//require_once('Helper.php');

$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';
$sbsp_admin_menu = SBSP_PLUGIN_DIR . 'includes/sbsp-admin-menu.php';
$sbsp_woo_custom_order_status = SBSP_PLUGIN_DIR . 'includes/woocommerce/sbsp-woo-custom-order-status.php';
$sbsp_woo_order_table_columns = SBSP_PLUGIN_DIR . 'includes/woocommerce/sbsp-woo-order-table-columns.php';
$sbsp_event_hooks = SBSP_PLUGIN_DIR . 'includes/platforms/sbsp-event-hooks.php';
$sbsp_link_scroll_click_event_fb = SBSP_PLUGIN_DIR . 'includes/ajax/sbsp-link-scroll-click-event-fb.php';
$sbsp_woo_order_table_bulk_actions = SBSP_PLUGIN_DIR . 'includes/woocommerce/sbsp-woo-order-table-bulk-actions.php';
$sbsp_order_autosave = SBSP_PLUGIN_DIR . 'includes/ajax/sbsp-order-autosave.php';
$sbsp_woo_checkout_process_hooks = SBSP_PLUGIN_DIR . 'includes/woocommerce/sbsp-woo-checkout-process-hooks.php';
$sbsp_set_customer_access = SBSP_PLUGIN_DIR . 'includes/ajax/sbsp-set-customer-access.php';
$sbsp_customer_courier_history_check = SBSP_PLUGIN_DIR . 'includes/ajax/sbsp-customer-courier-history-check.php';
$sbsp_head_body_hooks = SBSP_PLUGIN_DIR . 'includes/hooks/sbsp-head-body-hooks.php';
$sbsp_send_order_data_to_courier = SBSP_PLUGIN_DIR . 'includes/ajax/sbsp-send-order-data-to-courier.php';
$sbsp_footer_hooks = SBSP_PLUGIN_DIR . 'includes/templates/sbsp-footer-hooks.php';
$sbsp_woo_invoice_hooks = SBSP_PLUGIN_DIR . 'includes/woocommerce/sbsp-woo-invoice-hooks.php';

$sbsp_old_new_order_status_handler_1_1_0 = SBSP_PLUGIN_DIR . 'includes/update/1.1.0/sbsp-old-new-order-status-handler_1_1_0.php';
$sbsp_old_new_wp_option_name_handler_1_1_0 = SBSP_PLUGIN_DIR . 'includes/update/1.1.0/sbsp-old-new-wp-option-name-handler_1_1_0.php';
$sbsp_set_default_options_2_0_2 = SBSP_PLUGIN_DIR . 'includes/update/2.0.2/sbsp_set_default_options_2_0_2.php';
$sbsp_set_default_options_4_0_0 = SBSP_PLUGIN_DIR . 'includes/update/4.0.0/sbsp_set_default_options_4_0_0.php';
$sbsp_old_new_wp_option_name_handler_4_0_0 = SBSP_PLUGIN_DIR . 'includes/update/4.0.0/sbsp-old-new-wp-option-name-handler_4_0_0.php';

require_once $class_sbsp_license;

register_activation_hook(__FILE__, 'sbsp_plugin_activation');
function sbsp_plugin_activation() {

  global $wpdb;
  $table_name = $wpdb->prefix . 'sbsp_customers_data';

  $charset_collate = $wpdb->get_charset_collate();

  $sql = "CREATE TABLE IF NOT EXISTS $table_name (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    data_type VARCHAR(255) NOT NULL,
    data_value VARCHAR(255) NOT NULL UNIQUE,
    data_courier_history VARCHAR(255) NULL,
    data_courier_history_last_update_time VARCHAR(255) NULL,
    data_access VARCHAR(255) NOT NULL DEFAULT 'allowed'
  ) $charset_collate;";

  require_once ABSPATH . 'wp-admin/includes/upgrade.php';
  dbDelta($sql);

}

register_deactivation_hook( __FILE__, 'sbsp_plugin_deactivation' );

function sbsp_plugin_deactivation() {
    
}

add_action('plugins_loaded', 'sbsp_init');
function sbsp_init(){

  // Check if WooCommerce is active
  // if (!class_exists('WooCommerce')) {
  //     return;
  // }

}

add_action('admin_enqueue_scripts', 'sbsp_admin_enqueue_scripts');
function sbsp_admin_enqueue_scripts() {

  if(!SBSP_License::license_check()){
    return;
  }

  wp_enqueue_style(
    'sbsp-admin-style', // Handle
    SBSP_PLUGIN_URL . 'assets/css/sbsp-admin-style.css', // Path to your CSS file
    array(), // Dependencies
    SBSP_VERSION, // Version
    'all' // Media
  );

  wp_enqueue_script(
    'sbsp-set-customer-access', // Handle
    SBSP_PLUGIN_URL . 'assets/js/sbsp-set-customer-access.js', // Path to your JS file
    array('jquery'), // Dependencies, e.g. jQuery
    SBSP_VERSION, // Version
    true // Load in footer (recommended)
  );

  wp_localize_script('sbsp-set-customer-access', 'sbsp_set_customer_access_object', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce'    => wp_create_nonce( 'sbsp_set_customer_access_secure_nonce' )
  ));

  wp_enqueue_script(
    'sbsp-customer-courier-history-check', // Handle
    SBSP_PLUGIN_URL . 'assets/js/sbsp-customer-courier-history-check.js', // Path to your JS file
    array('jquery'), // Dependencies, e.g. jQuery
    SBSP_VERSION, // Version
    true // Load in footer (recommended)
  );

  $sbsp_access_token = get_option('sbsp_access_token');

  wp_localize_script('sbsp-customer-courier-history-check', 'sbsp_customer_courier_history_check_object', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce'    => wp_create_nonce( 'sbsp_customer_courier_history_check_secure_nonce' ),
    'access_token' => $sbsp_access_token ? $sbsp_access_token : ''
  ));


  wp_localize_script('sbsp-customer-courier-history-check', 'sbsp_save_customer_courier_history_data_object', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce'    => wp_create_nonce( 'sbsp_save_customer_courier_history_data_secure_nonce' ),
  ));

  wp_enqueue_script(
    'sbsp-send-order-data-to-courier', // Handle
    SBSP_PLUGIN_URL . 'assets/js/sbsp-send-order-data-to-courier.js', // Path to your JS file
    array('jquery'), // Dependencies, e.g. jQuery
    SBSP_VERSION, // Version
    true // Load in footer (recommended)
  );

  wp_localize_script('sbsp-send-order-data-to-courier', 'sbsp_send_order_data_to_courier_object', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce'    => wp_create_nonce( 'sbsp_send_order_data_to_courier_secure_nonce' ),
    'access_token' => $sbsp_access_token ? $sbsp_access_token : '',
    'steadfast_api_key' => get_option('sbsp_steadfast_api_key') ? get_option('sbsp_steadfast_api_key') : '',
    'steadfast_secret_key' => get_option('sbsp_steadfast_secret_key') ? get_option('sbsp_steadfast_secret_key') : '',
  ));

  wp_enqueue_script(
    'sbsp-order-print-invoice', // Handle
    SBSP_PLUGIN_URL . 'assets/js/sbsp-order-print-invoice.js', // Path to your JS file
    array('jquery'), // Dependencies, e.g. jQuery
    SBSP_VERSION, // Version
    true // Load in footer (recommended)
  );

}

require_once $sbsp_admin_menu;

if(SBSP_License::license_check() && get_option('sbsp_enable')){

  require_once $sbsp_woo_order_table_columns;
  require_once $sbsp_event_hooks;
  require_once $sbsp_link_scroll_click_event_fb;
  require_once $sbsp_woo_order_table_bulk_actions;
  require_once $sbsp_woo_custom_order_status;
  require_once $sbsp_order_autosave;
  require_once $sbsp_woo_checkout_process_hooks;
  require_once $sbsp_set_customer_access;
  require_once $sbsp_customer_courier_history_check;
  require_once $sbsp_head_body_hooks;
  require_once $sbsp_send_order_data_to_courier;
  require_once $sbsp_footer_hooks;
  require_once $sbsp_woo_invoice_hooks;

  if(!get_option('sbsp_1.1.0_database_update_complete', false)){
    require_once $sbsp_old_new_order_status_handler_1_1_0;
    require_once $sbsp_old_new_wp_option_name_handler_1_1_0;
    update_option('sbsp_1.1.0_database_update_complete', true);
  }

  if(!get_option('sbsp_2.0.2_database_update_complete', false)){
    require_once $sbsp_set_default_options_2_0_2;
    update_option('sbsp_2.0.2_database_update_complete', true);
  }

  if(!get_option('sbsp_4.0.0_database_update_complete', false)){
    require_once $sbsp_set_default_options_4_0_0;
    require_once $sbsp_old_new_wp_option_name_handler_4_0_0;
    update_option('sbsp_4.0.0_database_update_complete', true);
  }

}
