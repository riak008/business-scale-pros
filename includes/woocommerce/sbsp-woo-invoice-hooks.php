<?php

$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';

require_once $class_sbsp_license;

add_action('admin_menu', 'sbsp_add_woo_invoice_menu');

function sbsp_add_woo_invoice_menu(){
    add_dashboard_page('Invoice', 'Invoice', 'manage_options', 'sbsp-invoice', 'sbsp_woo_invoice_page');
}

function sbsp_woo_invoice_page(){
    if(!SBSP_License::license_check() || !isset($_GET['order_id']) || empty($_GET['order_id'])){
        wp_redirect( admin_url( 'edit.php?post_type=shop_order' ) );
        exit;
    }
}

add_action('init', 'sbsp_woo_generate_invoice');

function sbsp_woo_generate_invoice(){

    if(SBSP_License::license_check() && isset($_GET['page']) && $_GET['page'] == 'sbsp-invoice' && isset($_GET['order_id']) && !empty($_GET['order_id'])){
        $sbsp_woo_invoice = SBSP_PLUGIN_DIR . 'includes/templates/sbsp-woo-invoice.php';
        require_once $sbsp_woo_invoice;
        exit;
    }
}