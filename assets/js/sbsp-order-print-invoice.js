if (typeof jQuery === 'undefined') {
    var jq = document.createElement('script');
    jq.src = "https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js";
    jq.onload = initOrderPrintInvoice;
    document.head.appendChild(jq);
} else {
    initOrderPrintInvoice();
}

function initOrderPrintInvoice() {
    jQuery(function($) {
        $(document).ready(function() {

            $('.type-shop_order').on('click', '.sbsp-order-invoice-print-btn', function(event) {
                event.preventDefault();
                event.stopPropagation();
            });

            $('.sbsp-order-invoice-print-btn').click(function(event) {

                var order_ids = $('input[name="id[]"]:checked').map(function() {
                    return $(this).val();
                }).get();

                if (order_ids.length == 0){
                    var order_ids = $('input[name="post[]"]:checked').map(function() {
                        return $(this).val();
                    }).get();
                }

                console.log(order_ids);

                if (order_ids.length > 0) {
                    console.log(order_ids);
                    window.open(
                        'admin.php?page=sbsp-invoice&order_id=' + order_ids.join(','),
                        '_blank'
                    );

                    $('.sbsp-order-invoice-print-btn').each(function() {
                        var orderId = $(this).data('order-id');
                        if (order_ids.includes(orderId.toString())) {
                            console.log(orderId);
                          $(this).addClass('sbsp-woo-invoice-generated');
                        }
                    });
                } else {
                    var order_id = $(this).data('order-id');
                    console.log(order_id);
                    window.open(
                        'admin.php?page=sbsp-invoice&order_id=' + order_id,
                        '_blank'
                    );
                    $(this).addClass('sbsp-woo-invoice-generated');
                }                
            });

        });
    });
}