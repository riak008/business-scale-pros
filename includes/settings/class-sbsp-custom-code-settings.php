<?php

if (!defined('ABSPATH')) {
    exit;
}

$class_sbsp_license      = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';
$sbsp_promotional_header = SBSP_PLUGIN_DIR . 'includes/templates/headers/sbsp-promotional-header.php';

require_once $class_sbsp_license;

class SBSP_Custom_Code_Settings {

    public static function submit_custom_code_settings() {
        update_option('sbsp_head_code', wp_unslash($_POST['sbsp_head_code']));
        update_option('sbsp_body_start_code', wp_unslash($_POST['sbsp_body_start_code']));
        update_option('sbsp_body_end_code', wp_unslash($_POST['sbsp_body_end_code']));
    }

    public static function render_custom_code_settings() {

        if (isset($_POST['sbsp_save_custom_code_settings'])) {
            if (check_admin_referer('sbsp_custom_code_settings_form_nonce')) {

                self::submit_custom_code_settings();
    
                echo '<div class="updated notice"><p><strong>Settings saved.</strong></p></div>';
            } else {
                echo '<div class="error notice"><p><strong>Security check failed. Please try again.</strong></p></div>';
            }
        }

        // Get saved custom code options
        $head_code        = get_option('sbsp_head_code', '');
        $body_start_code  = get_option('sbsp_body_start_code', '');
        $body_end_code    = get_option('sbsp_body_end_code', '');
        ?>

        <div class="wrap">
            <?php 
              global $sbsp_promotional_header;
              require_once $sbsp_promotional_header;
            ?>
            
            <h1>Custom Code Settings</h1>

            <form method="post">
                <?php wp_nonce_field('sbsp_custom_code_settings_form_nonce'); ?>

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="sbsp_head_code">Head Code</label>
                        </th>
                        <td>
                            <textarea
                                name="sbsp_head_code"
                                id="sbsp_head_code"
                                rows="6"
                                style="width:100%;"
                            ><?= esc_textarea( $head_code ); ?></textarea>
                            <p class="description">
                                This code will be printed inside the &lt;head&gt; section (e.g. meta tags, verification tags, scripts).
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="sbsp_body_start_code">Body Start Code</label>
                        </th>
                        <td>
                            <textarea
                                name="sbsp_body_start_code"
                                id="sbsp_body_start_code"
                                rows="6"
                                style="width:100%;"
                            ><?= esc_textarea( $body_start_code ); ?></textarea>
                            <p class="description">
                                This code will be printed right after the opening &lt;body&gt; tag.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="sbsp_body_end_code">Body End Code</label>
                        </th>
                        <td>
                            <textarea
                                name="sbsp_body_end_code"
                                id="sbsp_body_end_code"
                                rows="6"
                                style="width:100%;"
                            ><?= esc_textarea( $body_end_code ); ?></textarea>
                            <p class="description">
                                This code will be printed just before the closing &lt;/body&gt; tag (good for tracking scripts).
                            </p>
                        </td>
                    </tr>
                </table>

                <p>
                    <input type="submit" class="button button-primary" name="sbsp_save_custom_code_settings" value="Save Settings">
                </p>
            </form>
        </div>

        <?php
    }
}
