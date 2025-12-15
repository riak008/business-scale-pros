<?php

update_option('sbsp_enable', 1);

update_option('sbsp_enable_order_autosave', 1);
update_option('sbsp_order_autosave_session_time', 5);

update_option('sbsp_check_11_digits_phone_number', 1);
update_option('sbsp_block_phone_numbers', 1);
update_option('sbsp_restrict_multiple_orders_same_phone_number', 1);
update_option('sbsp_restrict_multiple_orders_time', 24);
update_option('sbsp_restrict_multiple_orders_limit', 1);

update_option('sbsp_enable_customer_courier_history_column', 1);
update_option('sbsp_enable_customer_access_column', 1);

update_option('sbsp_enable_fb_capi', 1);
update_option('sbsp_enable_test_event_code_fb', 1);
update_option('sbsp_enable_order_flow_tracking_fb', 1);
update_option('sbsp_enable_AddToCart_funnel_checkout_fb', 1);
update_option('sbsp_enable_InitiateCheckout_funnel_checkout_fb', 1);

update_option('sbsp_use_original_order_creation_time_fb', 1);