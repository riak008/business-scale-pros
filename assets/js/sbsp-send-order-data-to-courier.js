if (typeof jQuery === 'undefined') {
    var jq = document.createElement('script');
    jq.src = "https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js";
    jq.onload = initSendToCourier;
    document.head.appendChild(jq);
} else {
    initSendToCourier();
}

function initSendToCourier() {
    jQuery(function($) {
        $(document).ready(function() {

            var order_total = 0;
            var order_id = 0;
            var $pathao_button = null;
            var $steadfast_button = null;
            var cities = [];

            $('.type-shop_order').on('click', '.sbsp-send-order-data-to-courier-btn', function(event) {
                event.preventDefault();
                event.stopPropagation();
            });

            $('.sbsp-send-order-data-to-courier-btn.steadfast').click(function(event) {

                var order_ids = $('input[name="id[]"]:checked').map(function() {
                    return $(this).val();
                }).get();

                if (order_ids.length == 0){
                    var order_ids = $('input[name="post[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();
                }

                console.log('Selected order IDs: ', order_ids);

                if (order_ids.length > 0) {
                    
                    process_array_of_order_ids(order_ids, 0);
                    
                } else {
                    $('#sbsp-send-order-to-steadfast-modal').css('display', 'flex');
                    $('#sbsp-steadfast-modal-invoice').val('');
                    $('#sbsp-steadfast-modal-recipient-name').val('');
                    $('#sbsp-steadfast-modal-recipient-phone').val('');
                    $('#sbsp-steadfast-modal-note').val('');
                    $('#sbsp-steadfast-modal-recipient-address').val('');
                    $('#sbsp-steadfast-modal-amount-to-collect').val(0);
                    
                    order_id = $(this).data('order-id');
                    $steadfast_button = $(this);

                    get_order_data(order_id, function(order_data){
                        console.log('Order data: ', order_data);
                        if(order_data.success){
                            let billing = order_data.data.billing;
                            let billing_address = [
                                billing.address_1,
                                billing.address_2,
                                billing.city,
                                billing.state,
                                billing.postcode,
                                billing.country
                            ].filter(Boolean).join(', ');
                            
                            $('#sbsp-steadfast-modal-invoice').val(order_data.data.invoice);
                            $('#sbsp-steadfast-modal-recipient-name').val(billing.first_name + ' ' + billing.last_name);
                            $('#sbsp-steadfast-modal-recipient-phone').val(billing.phone);
                            $('#sbsp-steadfast-modal-recipient-address').val(billing_address);
                            $('#sbsp-steadfast-modal-note').val(order_data.data.note);

                            let itemsList = [];

                            for (let i = 0; i < order_data.data.items.length; i++) {
                                let item = order_data.data.items[i];
                                itemsList.push(item.name + ' * ' + item.quantity);
                            }

                            $('#sbsp-steadfast-modal-items').val(itemsList.join(', '));

                            order_total = order_data.data.total;
                            $('#sbsp-steadfast-modal-amount-to-collect').val(order_total);
                        }
                    });
                }  

            });

            function get_order_data(order_id, callback){
                $.ajax({
                    url: sbsp_send_order_data_to_courier_object.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'sbsp_get_order_data',
                        _ajax_nonce: sbsp_send_order_data_to_courier_object.nonce,
                        order_id: order_id
                    },
                    success: function(response) {
                        if(callback){
                            callback(response);
                        }
                    }
                });
            }

            $('#sbsp-steadfast-modal-send-order').click(function(event) {
                var invoice = $('#sbsp-steadfast-modal-invoice').val();
                var recipient_name = $('#sbsp-steadfast-modal-recipient-name').val();
                var recipient_phone = $('#sbsp-steadfast-modal-recipient-phone').val();
                var recipient_address = $('#sbsp-steadfast-modal-recipient-address').val();
                if(recipient_address.length < 1){
                    alert('Recipient address must be at least 1 characters');
                    return;
                }
                var note = $('#sbsp-steadfast-modal-note').val();
                var items = $('#sbsp-steadfast-modal-items').val();
                order_total = $('#sbsp-steadfast-modal-amount-to-collect').val();

                send_order_data_to_steadfast(order_id, invoice, recipient_name, recipient_phone, recipient_address, note, order_total, items);
            });

            $('#sbsp-send-order-to-steadfast-modal-close').click(function(event) {
                $('#sbsp-send-order-to-steadfast-modal').hide();
            });

            function send_order_data_to_steadfast(order_id, invoice, recipient_name, recipient_phone, recipient_address, note, order_total, items){
                access_token = sbsp_send_order_data_to_courier_object.access_token;
                api_key = sbsp_send_order_data_to_courier_object.steadfast_api_key;
                secret_key = sbsp_send_order_data_to_courier_object.steadfast_secret_key;

                if(!(order_id && invoice && recipient_name && recipient_phone && recipient_address && order_total && access_token && api_key && secret_key)){
                    toastr.error('Please fill all the fields');
                    return;
                }

                $.ajax({
                    url: "https://bsp.startup-bd.com/api/sbsp-send-order-to-steadfast",
                    type: "POST",
                    contentType: "application/json",   // IMPORTANT
                    processData: false,                // IMPORTANT
                    headers: {
                        "Authorization": "Bearer " + access_token
                    },
                    data: JSON.stringify({
                        invoice: invoice,
                        recipient_name: recipient_name,
                        recipient_phone: recipient_phone,
                        recipient_address: recipient_address,
                        note: note,
                        items: items,
                        order_total: order_total,
                        api_key: api_key,
                        secret_key: secret_key,
                    }),
                    success: function(res) {
                        console.log('Response from Startup BD: ', res);
                        if(res.error){
                            toastr.error(res.message);
                        } else {
                            toastr.success(order_id + ' - ' + 'sent to Steadfast successfully');
                            update_steadfast_order_data(order_id, res);
                            $('.' + order_id + '.sbsp-send-order-data-to-courier-btn.steadfast').addClass('sent-to-courier');
                            $('#sbsp-send-order-to-steadfast-modal').hide();
                        }
                    },
                    error: function(xhr) {
                        toastr.error('API Error');
                        console.log("ERROR:", xhr.responseText);
                    }
                });
                
            }

            function update_steadfast_order_data(order_id, data){
                $.ajax({
                    url: sbsp_send_order_data_to_courier_object.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'sbsp_update_steadfast_order_data',
                        _ajax_nonce: sbsp_send_order_data_to_courier_object.nonce,
                        order_id: order_id,
                        data: JSON.stringify(data)
                    },
                    success: function(response) {
                        console.log('Updated order Steadfast data: ', response);
                    },
                    error: function(xhr) {
                        console.log('Error updating Steadfast order data');
                    }
                });
            }

            function process_array_of_order_ids(order_ids, index){
                if(!Array.isArray(order_ids) || !order_ids.length > 0){
                    return;
                }

                if(index >= order_ids.length) return;

                var order_id = order_ids[index];

                console.log('Processing order ID: ', order_id);

                var invoice = '';
                var recipient_name = '';
                var recipient_phone = '';
                var recipient_address = '';
                var note = '';
                var items = '';
                var order_total = 0;

                get_order_data(order_id, function(order_data){
                    console.log('Order data: ', order_data);
                    if(order_data.success){
                        let billing = order_data.data.billing;
                        let billing_address = [
                            billing.address_1,
                            billing.address_2,
                            billing.city,
                            billing.state,
                            billing.postcode,
                            billing.country
                        ].filter(Boolean).join(', ');

                        invoice = order_data.data.invoice;
                        recipient_name = billing.first_name + ' ' + billing.last_name;
                        recipient_phone = billing.phone;
                        recipient_address = billing_address;
                        note = order_data.data.note;
                        order_total = order_data.data.total;

                        let itemsList = [];

                        for (let i = 0; i < order_data.data.items.length; i++) {
                            let item = order_data.data.items[i];
                            itemsList.push(item.name + ' * ' + item.quantity);
                        }

                        items = itemsList.join(', ');
                        
                        send_order_data_to_steadfast(order_id, invoice, recipient_name, recipient_phone, recipient_address, note, order_total, items);
                    }
                });

                process_array_of_order_ids(order_ids, index + 1);
            }

        });
    });
}