<?php

defined( 'ABSPATH' ) || exit;

$order_ids = isset($_GET['order_id']) 
? array_map(
    function($id) {
        return intval(sanitize_text_field($id));
    },
    explode(',', wp_unslash($_GET['order_id']))
)
: [];

if ( empty( $order_ids ) ) {
    wp_redirect( admin_url( 'edit.php?post_type=shop_order' ) );
    exit();
}

$business_name    = get_option( 'sbsp_woo_invoice_business_name' ) ?? '';
$business_address = get_option( 'sbsp_woo_invoice_business_address' ) ?? '';
$business_email   = get_option( 'sbsp_woo_invoice_business_email' ) ?? '';
$business_phone   = get_option( 'sbsp_woo_invoice_business_phone' ) ?? '';

function get_option_with_default($option_name, $default) {
    $val = get_option($option_name);
    if ($val === null || $val === false || $val == 0) {
        return $default;
    }
    return $val;
}

$invoice_font_size = get_option_with_default('sbsp_woo_invoice_font_size', 14);
$invoice_line_height = get_option_with_default('sbsp_woo_invoice_line_height', 18);
$invoice_height = get_option_with_default('sbsp_woo_invoice_height', 29.7);
$invoice_width = get_option_with_default('sbsp_woo_invoice_width', 21);    

$invoice_size_unit = get_option( 'sbsp_woo_invoice_size_unit', 'cm');

$custom_logo_id = get_theme_mod('custom_logo');
$business_logo = wp_get_attachment_image_url($custom_logo_id, 'full');

?>

<!doctype html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="ie=edge">
        <title><?php echo 'Invoice'; ?></title>

        <style>

            @import url("https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;700&amp;display=swap");

            body{
                background-color: #e7e7e7!important;
            }

            body p{
                margin-top: 0!important;
                margin-bottom: 2px!important;
            }

            .invoice_container{
                font-family: 'Inter', sans-serif;
                color: #333;
                margin: 20px 0px;
                padding: 0;
                box-sizing: border-box;
                display: flex;
                flex-direction: column;
                gap: 20px;
                justify-content: center;
                align-items: center;
                width: 100%;
                height: 100%;
            }

            .invoice_container, .invoice_container p{
                font-size: <?= $invoice_font_size ?>px!important;
                line-height: <?= $invoice_line_height ?>px!important;
            }

            .sbsp-invoice-print-page{
                background: white;
                overflow: hidden;
                padding: 20px!important;
                width: <?= $invoice_width ?><?= $invoice_size_unit ?>!important;
                height: <?= $invoice_height ?><?= $invoice_size_unit ?>!important;
            }

            .invoice_logo img{
                width: 30px!important;
            }

            table{
                width: 100%;
                border-collapse: collapse;
            }

            table th{
                font-weight: 700!important;
            }

            table th, table td{
                padding: 5px!important;
                border: 1px solid #b2b2b2; 
            }
        </style>

    </head>

    <body>
        <div class="invoice_container">
<?php

foreach ($order_ids as $order_id) {
    $order = wc_get_order( $order_id );

    if(!$order){
        continue;
    }

    $steadfast_order_data = get_post_meta($order_id, 'sbsp_order_steadfast_data', true);
    $pathao_order_data = get_post_meta($order_id, 'sbsp_order_pathao_data', true);

    $consignment_id = '';
    $tracking_code = '';
    $amount_to_collect = '';
    $courier_name = '';

    if($steadfast_order_data){
        $courier_name = 'Steadfast';
        $consignment_id = $steadfast_order_data['consignment_id'];
        $amount_to_collect = $steadfast_order_data['amount_to_collect'];
    }elseif($pathao_order_data){
        $courier_name = 'Pathao';
        $consignment_id = $pathao_order_data['consignment_id'];
        $amount_to_collect = $pathao_order_data['amount_to_collect'];
    }

    $order_data = $order->get_data();
    $item_details = $order->get_items();

    $shipping_total = $order->get_shipping_total();

    $recipient_name = $order_data['billing']['first_name'] . ' ' . $order_data['billing']['last_name'];

    $recipient_address = implode(', ', array_filter([
        $order->get_billing_address_1(),
        $order->get_billing_address_2(),
        $order->get_billing_city(),
        $order->get_billing_state(),
        $order->get_billing_postcode(),
        $order->get_billing_country()
    ]));

    $recipient_phone = $order_data['billing']['phone'];

    $recipient_email = $order_data['billing']['email'];

    ?>

    <div class="sbsp-invoice-print-page" data-width="<?= $invoice_width ?>" data-height="<?= $invoice_height ?>" data-unit="<?= $invoice_size_unit ?>">
        <div class="invoice_header">
            <?php
                if($business_logo){
                    ?>
                    <div class="invoice_logo">
                        <img src="<?= $business_logo ?>" alt="Business Logo">
                    </div>
                    <?php
                }
            ?>
            <p style="font-weight: bold;"><?= $courier_name ?></p>
            <p style="font-weight: bold;">CN ID:<?= $consignment_id ?></p>
            <p style="font-weight: bold; margin-bottom: 10px!important;">COD Amount:<?= $amount_to_collect ?></p>
            <?php if($business_name){ ?>
                <p><?= $business_name ?></p>
            <?php } ?>
            <?php if($business_address){ ?>
                <p><?= $business_address ?></p>
            <?php } ?>
            <?php if($business_phone){ ?>
                <p><?= $business_phone ?></p>
            <?php } ?>
            <?php if($business_email){ ?>
                <p><?= $business_email ?></p>
            <?php } ?>

            <p style="font-weight: bold; margin-top: 10px!important;"> Invoice to:</p>

            <?php if($recipient_name){ ?>
                <p><?= $recipient_name ?></p>
            <?php } ?>
            <?php if($recipient_address){ ?>
                <p><?= $recipient_address ?></p>
            <?php } ?>
            <?php if($recipient_phone){ ?>
                <p><?= $recipient_phone ?></p>
            <?php } ?>
            <?php if($recipient_email){ ?>
                <p><?= $recipient_email ?></p>
            <?php } ?>
        </div>

        <div class="invoice_body" style="margin-top: 10px!important;">
            <table>
                <thead style="background-color:rgb(234, 234, 234);">
                <tr>
                    <th>Item</th>
                    <th>Total</th>
                </tr>
                </thead>
                <tbody>

                <?php foreach ( $item_details as $item_id => $item ) : 
                    $product = $item->get_product();
                    $price   = $product ? $product->get_price() : 0;
                ?>
                    <tr>
                        <td>
                            <?= $item->get_name() ?> 
                            (<?= $item->get_quantity() ?> × <?= $price ?>)
                        </td>
                        <td>
                            <?= $item->get_total() ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                </tbody>
                <tfoot>
                    <tr>
                        <td>Shipping Charge</td>
                        <td><?= $shipping_total ?></td>
                    </tr>
                    <tr>
                        <td>Total</td>
                        <td><?= $order->get_total() ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <?php
    update_post_meta($order_id, 'sbsp_woo_invoice_data', 'yes');
}

?>

    
        
</div>
<script src="https://code.jquery.com/jquery-3.7.0.min.js" integrity="sha256-3fpqzprjKU9e7t6ovlxbbfdujmg77fZ88m7C7qeZ/mM=" crossorigin="anonymous"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', async () => {
        const { jsPDF } = window.jspdf;

        const pages = document.querySelectorAll('.sbsp-invoice-print-page');
        if (pages.length === 0) return; // no pages found

        // Get data attributes from first page
        const firstPage = pages[0];
        const width = parseFloat(firstPage.getAttribute('data-width'));
        const height = parseFloat(firstPage.getAttribute('data-height'));
        const unit = firstPage.getAttribute('data-unit');

        // Validate
        const supportedUnits = ['pt', 'mm', 'cm', 'in', 'px'];
        if (!width || !height || !supportedUnits.includes(unit)) {
            console.error('Invalid or unsupported width, height, or unit:', width, height, unit);
            return;
        }

        // Initialize jsPDF with exact size and unit from data attributes
        const doc = new jsPDF({
            unit: unit,
            format: [width, height],
        });

        for (let i = 0; i < pages.length; i++) {
            const canvas = await html2canvas(pages[i], { scale: 3 });
            const imgData = canvas.toDataURL('image/png');

            if (i > 0) doc.addPage([width, height]);

            doc.addImage(imgData, 'PNG', 0, 0, width, height);
        }

        doc.save('multipage.pdf');
    });
    </script>

</body>
</html>

<?php
