<?php

class SBSP_License {

    public static function submit_license_settings() {
        if(isset($_POST['license_key']) && !empty($_POST['license_key'])){
            update_option('sbsp_license_key', isset($_POST['license_key']) ? sanitize_text_field($_POST['license_key']) : '');
        }

        echo '<div class="updated notice"><p><strong>Settings saved successfully.</strong></p></div>';
    }

    public static function render_license_settings() {
        // Check if form is submitted and nonce is valid
        if (isset($_POST['sbsp_save_license_settings'])) {
            if (check_admin_referer('sbsp_license_settings_form_nonce')) {
                self::submit_license_settings();
            } else {
                echo '<div class="error notice"><p><strong>Security check failed. Please try again.</strong></p></div>';
            }
        }

        ?>

        <div class="wrap">
            <?php include SBSP_PLUGIN_DIR . 'includes/headers/promotional-header.php'; ?>
            
            <h1>License Settings</h1>
            <form method="post">
                <?php wp_nonce_field('sbsp_license_settings_form_nonce'); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">License Key</th>
                        <td>
                            <input style="width: 100%;height: 45px;" type="text" name="license_key" value="" placeholder="<?= SBSP_License::license_check() ? 'Active' : 'Not Active' ?>">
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

    public static function license_decrypt($encryptedData) {

        if(gettype($encryptedData) !== 'string' || empty($encryptedData)){
            return false;
        }

        $cipher = "AES-256-CBC";
        $key = "y7W@9zL!c3D^kR0#qB1XpG%uV$2nTfA&";
    
        $data = base64_decode($encryptedData);

        if(gettype($data) !== 'string' || empty($data)){
            return false;
        }
    
        $ivLength = openssl_cipher_iv_length($cipher);

        if (strlen($data) <= $ivLength) {
            return false;
        }
    
        $iv = substr($data, 0, $ivLength);
    
        $cipherText = substr($data, $ivLength);
    
        return openssl_decrypt($cipherText, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    }

    public static function license_check() {

        // if (get_option('sbsp_license_key') !== md5($_SERVER['HTTP_HOST'] . '.sbsp') ) {
        //     return false;
        // }

        date_default_timezone_set('Asia/Dhaka');
        // ini_set('display_errors', 0);
        // ini_set('log_errors', 1);
        // error_reporting(E_ALL);


        $license_key = get_option('sbsp_license_key', false);

        if(gettype($license_key) !== 'string' || empty($license_key)){
            return false;
        }

        $decrypted_license_key = self::license_decrypt($license_key);

        if(gettype($decrypted_license_key) !== 'string' || empty($decrypted_license_key)){
            return false;
        }

        $license_array = explode('+', $decrypted_license_key);

        if(!is_array($license_array) || count($license_array) != 2){
            return false;
        }

        if($license_array[0] != ($_SERVER['HTTP_HOST'] . '.sbsp')){
            return false;
        }

        if($license_array[1] == 'lifetime'){
            return true;
        }

        if((int)$license_array[1] < time()){
            return false;
        }
    
        return true;
    }

    public static function referer_license_check(){
        // if(get_option('sbsp_license_key') !== md5(parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) . '.sbsp')){
        //     return false;
        // }

        date_default_timezone_set('Asia/Dhaka');
        // ini_set('display_errors', 0);
        // ini_set('log_errors', 1);
        // error_reporting(E_ALL);

        $license_key = get_option('sbsp_license_key', false);

        if(gettype($license_key) !== 'string' || empty($license_key)){
            return false;
        }

        $decrypted_license_key = self::license_decrypt($license_key);

        if(gettype($decrypted_license_key) !== 'string' || empty($decrypted_license_key)){
            return false;
        }

        $license_array = explode('+', $decrypted_license_key);

        if(!is_array($license_array) || count($license_array) != 2){
            return false;
        }

        if($license_array[0] != (parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST) . '.sbsp')){
            return false;
        }

        if($license_array[1] == 'lifetime'){
            return true;
        }

        if((int)$license_array[1] < time()){
            return false;
        }

        return true;
    }

}