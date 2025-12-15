<?php

$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';

require_once $class_sbsp_license;

if(SBSP_License::license_check()){
    add_action('wp_head', 'sbsp_head_code');
    add_action('wp_body_open', 'sbsp_body_start_code');
    add_action('wp_body_close', 'sbsp_body_end_code');
}

function sbsp_head_code() {
    $sbsp_head_code = get_option('sbsp_head_code', '');
    echo $sbsp_head_code;
}

function sbsp_body_start_code() {
    $sbsp_body_start_code = get_option('sbsp_body_start_code', '');
    echo $sbsp_body_start_code;
}

function sbsp_body_end_code() {
    $sbsp_body_end_code = get_option('sbsp_body_end_code', '');
    echo $sbsp_body_end_code;
}