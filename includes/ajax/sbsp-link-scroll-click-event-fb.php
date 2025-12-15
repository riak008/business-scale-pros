<?php

$class_sbsp_fb_capi = SBSP_PLUGIN_DIR . 'includes/platforms/class-sbsp-fb-capi.php';
$class_sbsp_functions = SBSP_PLUGIN_DIR . 'includes/functions/class-sbsp-functions.php';
$class_sbsp_fb_functions = SBSP_PLUGIN_DIR . 'includes/functions/class-sbsp-fb-functions.php';
$class_sbsp_license = SBSP_PLUGIN_DIR . 'includes/license/class-sbsp-license.php';

require_once $class_sbsp_fb_capi;
require_once $class_sbsp_functions;
require_once $class_sbsp_fb_functions;
require_once $class_sbsp_license;

add_action('wp_footer', 'sbsp_link_scroll_click_event_fb_script');
function sbsp_link_scroll_click_event_fb_script() {

    if(!SBSP_License::license_check()){
        return;
    }

    $link_events = get_option('sbsp_fb_link_events', []);
    $scroll_events = get_option('sbsp_fb_scroll_events', []);
    $click_events = get_option('sbsp_fb_click_events', []);
    $time_events = get_option('sbsp_fb_time_events', []);

    $sbsp_link_scroll_click_event_track_fb_nonce = wp_create_nonce('sbsp_link_scroll_click_event_track_fb_nonce');

    ?>
    <!-- Include jQuery from CDN if not loaded -->
    <script>
        if (typeof jQuery === 'undefined') {
            var jq = document.createElement('script');
            jq.src = "https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js";
            jq.onload = initSBSPLinkScrollClickScript;
            document.head.appendChild(jq);
        } else {
            initSBSPLinkScrollClickScript();
        }

        function initSBSPLinkScrollClickScript() {
            jQuery(function($) {
                const sbspLinkEvents = <?= json_encode($link_events) ?>;
                const sbspScrollEvents = <?= json_encode($scroll_events) ?>;
                const sbspClickEvents = <?= json_encode($click_events) ?>;
                const sbspTimeEvents = <?= json_encode($time_events) ?>;

                function sbspSendEvent(eventName) {console.log('eventName', eventName);
                    $.ajax({
                        url: "<?= admin_url('admin-ajax.php') ?>",
                        type: 'POST',
                        data: {
                            action: 'sbsp_link_scroll_click_event_track_fb',
                            event_name: eventName,
                            _wpnonce: "<?= $sbsp_link_scroll_click_event_track_fb_nonce ?>"
                        },
                        success: function(response) {
                            console.log(response);
                        }
                    });
                }

                function sbspMatchLink(link) {
                    if (!link || link == '/') return true;
                    return window.location.href.indexOf(link) !== -1;
                }

                sbspLinkEvents.forEach(e => {
                    if (e.link && e.event_name) {
                        if (sbspMatchLink(e.link)) {
                            sbspSendEvent(e.event_name);
                        }
                    }
                });

                sbspClickEvents.forEach(e => {
                    if (e.selector && e.event_name) {
                        $(e.selector).one('click', function() {
                            sbspSendEvent(e.event_name);
                        });
                    }
                });

                sbspTimeEvents.forEach(e => {
                    if (e.link && e.event_name && e.seconds) {
                        if (sbspMatchLink(e.link)) {
                            setTimeout(() => {
                                sbspSendEvent(e.event_name);
                            }, e.seconds * 1000);
                        }
                    }
                });

                const sbspPercentEventsFb = [];

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        const $el = $(entry.target);
                        let events = $el.data('sbsp-scroll-events-fb') || [];

                        if (entry.isIntersecting && entry.intersectionRatio >= 0.5) {
                            events.forEach(ev => {
                                if (!ev.sent) {
                                    sbspSendEvent(ev.name);
                                    ev.sent = true;
                                }
                            });
                        }

                        $el.data('sbsp-scroll-events-fb', events);
                    });
                }, { threshold: [0.5] });

                sbspScrollEvents.forEach(e => {
                    if (!e.link || !e.depth || !e.event_name) return;
                    if (!sbspMatchLink(e.link)) return;

                    if (e.depth.startsWith("#") || e.depth.startsWith(".")) {
                        $(e.depth).each(function() {
                            const $el = $(this);
                            let events = $el.data('sbsp-scroll-events-fb') || [];

                            events.push({
                                name: e.event_name,
                                sent: false
                            });

                            $el.data('sbsp-scroll-events-fb', events);

                            observer.observe(this);
                        });
                    }

                    else if (e.depth.endsWith("%")) {
                        const percent = parseInt(e.depth, 10);
                        if (!isNaN(percent)) {
                            sbspPercentEventsFb.push({
                                name: e.event_name,
                                percent: percent,
                                fired: false
                            });
                        }
                    }
                });

                $(window).on("scroll", () => {
                    const scrollTop = $(window).scrollTop();
                    const windowHeight = window.innerHeight;
                    const scrollableHeight = $(document).height() - windowHeight;

                    if (scrollableHeight <= 0) return;

                    const scrolledPercent = (scrollTop / scrollableHeight) * 100;

                    sbspPercentEventsFb.forEach(ev => {
                        if (!ev.fired && scrolledPercent >= ev.percent) {
                            sbspSendEvent(ev.name);
                            ev.fired = true;
                        }
                    });
                });

            });
        }
    </script>
    <?php
}

// Handle AJAX
add_action('wp_ajax_sbsp_link_scroll_click_event_track_fb', 'sbsp_link_scroll_click_event_track_fb');
add_action('wp_ajax_nopriv_sbsp_link_scroll_click_event_track_fb', 'sbsp_link_scroll_click_event_track_fb');
function sbsp_link_scroll_click_event_track_fb() {

    if(!SBSP_License::license_check()){
        wp_send_json_error('License check failed.');
        wp_die();
    }

    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'sbsp_link_scroll_click_event_track_fb_nonce')) {
        // wp_send_json_error('Security check failed.');
        // wp_die();
    }

    $event_name = sanitize_text_field($_POST['event_name'] ?? '');

    $user_data = [];
    $custom_data = [];

    if (is_user_logged_in()) {
        $user_data = SBSP_FB_Functions::get_hashed_user_data_fb();
    }

    $user_data = SBSP_FB_Functions::get_http_client_data_fb($user_data);

    if($event_name == 'AddToCart' || $event_name == 'InitiateCheckout'){
        $custom_data = [
            'currency' => SBSP_Functions::get_currency_code(),
            'value' => 0,
            'contents' => [],
        ];

        $cart_items = WC()->cart->get_cart();
        $contents = [];
        $content_ids = [];
        $num_items = 0;

        foreach ( $cart_items as $cart_item ) {
            $product = $cart_item['data'];
            $contents[] = [
                'id' => $product->get_id(),
                'quantity' => $cart_item['quantity'],
                // 'price' => $product->get_price(),
            ];
            $content_ids[] = $product->get_id();
            $num_items += $cart_item['quantity'];
        }

        $custom_data['contents'] = $contents;
        $custom_data['content_ids'] = $content_ids;

        $custom_data['num_items'] = $num_items;
        $custom_data['value'] = WC()->cart->get_total('edit');
    }

    if ($event_name) {
        $return = SBSP_FB_CAPI::send_event($event_name, $custom_data, $user_data);
    }
    
    wp_send_json_success($event_name . " Event sent to Facebook.");
    wp_die();
}
