if (typeof jQuery === 'undefined') {
  var jq = document.createElement('script');
  jq.src = "https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js";
  jq.onload = initCustomerCourierHistoryCheck;
  document.head.appendChild(jq);
} else {
  initCustomerCourierHistoryCheck();
}

function initCustomerCourierHistoryCheck() {
  jQuery(function($) {
      $(document).ready(function() {

        $('.sbsp-customer-courier-history').each(function() {
          var customer_courier_history_div = $(this);
          var phone = $(this).data('phone');
      
          console.log('Getting customer courier history data from DB for phone ' + phone);
          // Send AJAX request
          $.ajax({
            url: sbsp_customer_courier_history_check_object.ajax_url,
            type: 'POST',
            data: {
              action: 'sbsp_customer_courier_history_percent_check',
              _ajax_nonce: sbsp_customer_courier_history_check_object.nonce,
              phone: phone
            },
            success: function(response) {
              if(response.success){
                if(response.data && !response.data.update_courier_history){
                  show_customer_courier_history_percent_data(customer_courier_history_div, response.data);
                }else{
                  get_show_save_customer_courier_history_data(phone, customer_courier_history_div);
                }
              }else{
                get_show_save_customer_courier_history_data(phone, customer_courier_history_div);
              }
            },
            error: function(error) {
              console.error('Error retriving data from database for phone ' + phone + ':', error);
            }
          });
        });

        function get_show_save_customer_courier_history_data(phone, customer_courier_history_div){
          console.log('Getting customer courier history data from API for phone ' + phone);
          access_token = sbsp_customer_courier_history_check_object.access_token;
          if(access_token){
            $.ajax({
              url: 'https://bsp.startup-bd.com/api/sbsp-courier-history/',
              type: 'POST',
              headers: {
                "Authorization": "Bearer " + access_token,
                "Content-Type": "application/json"
              },
              data: JSON.stringify({ phone }),
              success: function(response) {
                courier_history = response;
                var total = 0;
                var success = 0;
                var cancel = 0;
                Object.values(courier_history).forEach(function(history) {
                  total += history.total;
                  success += history.success;
                  cancel += history.cancel;
                });
                var success_percent = (success / total) * 100;
                var cancel_percent = (cancel / total) * 100;
                show_customer_courier_history_percent_data(customer_courier_history_div, {
                  total_order: total,
                  total_success: success,
                  total_cancel: cancel,
                  success_percent: success_percent,
                  cancel_percent: cancel_percent
                });

                $.ajax({
                  url: sbsp_save_customer_courier_history_data_object.ajax_url,
                  type: 'POST',
                  data: {
                    action: 'sbsp_save_customer_courier_history_data',
                    _ajax_nonce: sbsp_save_customer_courier_history_data_object.nonce,
                    phone: phone,
                    courier_history_data: JSON.stringify(courier_history)
                  },
                  success: function(response) {
                    if(response.success){
                      console.log(response.data);
                    }else{
                      console.error(response.data);
                    }
                  },
                  error: function(error) {
                    console.error('Error saving data to database for phone ' + phone + ':', error);
                  }
                });
              },
              error: function(error) {
                console.error('Error retriving data from API for phone ' + phone + ':', error);
              }
            });
          }else{
            console.error('Access token not found');
          }
        }

        function show_customer_courier_history_percent_data(customer_courier_history_div, customer_courier_history ){
          customer_courier_history_div.find('.sbsp-customer-success').first().css('width', customer_courier_history.success_percent + '%');
          customer_courier_history_div.find('.sbsp-customer-cancel').first().css('width', customer_courier_history.cancel_percent + '%');

          $message = 'Total: ' + customer_courier_history.total_order + ' Success: ' + customer_courier_history.total_success + ' Cancel: ' + customer_courier_history.total_cancel;

          customer_courier_history_div.find('.sbsp-customer-courier-history-text').first().text($message);
        }

      });
  });
}