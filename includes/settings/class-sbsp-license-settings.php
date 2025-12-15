<?php

if (!defined('ABSPATH')) {
    exit;
}

$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';
$sbsp_promotional_header = SBSP_PLUGIN_DIR . 'includes/templates/headers/sbsp-promotional-header.php';

require_once $class_sbsp_license;

class SBSP_License_Settings {

    public static function submit_license_settings() {
        if(isset($_POST['license_key']) && !empty($_POST['license_key'])){
            update_option('sbsp_license_key', isset($_POST['license_key']) ? sanitize_text_field($_POST['license_key']) : '');
        }

        if(isset($_POST['access_token']) && !empty($_POST['access_token'])){
            update_option('sbsp_access_token', isset($_POST['access_token']) ? sanitize_text_field($_POST['access_token']) : '');
        }

        echo '<div class="updated notice"><p><strong>Settings saved successfully.</strong></p></div>';
    }

    public static function render_license_settings() {
        
        if (isset($_POST['sbsp_save_license_settings'])) {
            if (check_admin_referer('sbsp_license_settings_form_nonce')) {
                self::submit_license_settings();
            } else {
                echo '<div class="error notice"><p><strong>Security check failed. Please try again.</strong></p></div>';
            }
        }

        date_default_timezone_set('Asia/Dhaka');
        // ini_set('display_errors', 0);
        // ini_set('log_errors', 1);
        // error_reporting(E_ALL);

        $license_key = get_option('sbsp_license_key', false);
        
        $license_array = null;
        $license_expiry = null;
        $license_domain_check = null;

        if(gettype($license_key) === 'string' && !empty($license_key)){

            $decrypted_license_key = SBSP_License::license_decrypt($license_key);

            if(gettype($decrypted_license_key) === 'string' && !empty($decrypted_license_key)){
                $license_array = explode('+', $decrypted_license_key);
        
                if(is_array($license_array) && count($license_array) == 2){
                    if($license_array[0] == ($_SERVER['HTTP_HOST'] . '.sbsp')){
                        $license_domain_check = true;
                        if($license_array[1] == 'lifetime'){
                            $license_expiry = 'Lifetime';
                        }else{
                            // $license_expiry = date("Y-m-d H:i:s", (int)$license_array[1]);
                            $license_expiry = (int)$license_array[1];
                        }
                    }
                }
            }
        }

        ?>

        <div class="wrap">
            <?php 
              global $sbsp_promotional_header;
              require_once $sbsp_promotional_header;
            ?>
            
            <h1>License Settings</h1>
            <form method="post">
                <?php wp_nonce_field('sbsp_license_settings_form_nonce'); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">License Validity</th>
                        <td>
                            <?php 
                                if($license_expiry === 'Lifetime'){
                                    echo 'Lifetime';
                                }elseif(!empty($license_expiry)){
                                    echo date("d", $license_expiry) . ' ' . date("F", $license_expiry) . ' ' . date("Y", $license_expiry) . ', ' . date("H:i:s", $license_expiry);
                                }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">License Key</th>
                        <td>
                            <input style="width: 100%;height: 45px;" type="text" name="license_key" value="" placeholder="<?= SBSP_License::license_check() ? 'Active' : 'Not Active' ?>">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Access token</th>
                        <td>
                            <input style="width: 100%;height: 45px;" type="password" name="access_token" value="<?= get_option('sbsp_access_token'); ?>">
                        </td>
                    </tr>
                </table>

                <p>
                    <input type="submit" class="button button-primary" name="sbsp_save_license_settings" value="Save Settings">
                </p>
            </form>
        </div>

        <?php
    }
}
