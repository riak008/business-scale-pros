<?php

add_action( 'admin_footer', 'sbsp_send_order_to_steadfast_modal' );
function sbsp_send_order_to_steadfast_modal() {
    ?>
    <style>
        #sbsp-send-order-to-steadfast-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
            align-items: center;
            justify-content: center;
        }

        #sbsp-send-order-to-steadfast-modal .modal-content {
            background-color: #fefefe;
            padding: 20px;
            border: 1px solid #888;
            width: 90%;
            max-width: 600px;
            position: relative;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        #sbsp-send-order-to-steadfast-modal .modal-content #sbsp-send-order-to-steadfast-modal-close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            position: absolute;
            top: 10px;
            right: 15px;
        }

        .sbsp-steadfast-modal-form {
            display: grid;
            grid-template-columns: repeat(2, 1fr); /* two columns */
            gap: 15px; /* space between fields */
        }

        .form-field {
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        .form-field label {
            margin-bottom: 5px;
            font-weight: bold;
        }
    </style>
    <div id="sbsp-send-order-to-steadfast-modal">
        <div class="modal-content">
            <span id="sbsp-send-order-to-steadfast-modal-close">&times;</span>
            
            <div class="sbsp-steadfast-modal-form">

                <div class="form-field">
                    <label for="sbsp-steadfast-modal-invoice">Invoice*</label>
                    <input type="text" id="sbsp-steadfast-modal-invoice" name="sbsp-steadfast-modal-invoice" value="">
                </div>

                <div class="form-field">
                    <label for="sbsp-steadfast-modal-recipient-name">Recipient Name*</label>
                    <input type="text" id="sbsp-steadfast-modal-recipient-name" name="sbsp-steadfast-modal-recipient-name" value="">
                </div>

                <div class="form-field">
                    <label for="sbsp-steadfast-modal-recipient-phone">Recipient Phone*</label>
                    <input type="text" id="sbsp-steadfast-modal-recipient-phone" name="sbsp-steadfast-modal-recipient-phone" value="">
                </div>

                <div class="form-field">
                    <label for="sbsp-steadfast-modal-recipient-address">Recipient Address*</label>
                    <input type="text" id="sbsp-steadfast-modal-recipient-address" name="sbsp-steadfast-modal-recipient-address" value="">
                </div>

                <div class="form-field">
                    <label for="sbsp-steadfast-modal-amount-to-collect">Amount To Collect*</label>
                    <input type="number" id="sbsp-steadfast-modal-amount-to-collect" name="sbsp-steadfast-modal-amount-to-collect" value="0">
                </div>

                <div class="form-field">
                    <label for="sbsp-steadfast-modal-note">Note*</label>
                    <input type="text" id="sbsp-steadfast-modal-note" name="sbsp-steadfast-modal-note" value="">
                </div>

                <div class="form-field" style="display: none;">
                    <label for="sbsp-steadfast-modal-items">Items*</label>
                    <input type="text" id="sbsp-steadfast-modal-items" name="sbsp-steadfast-modal-items" value="">
                </div>

                <div class="form-field">
                    <button style="width: fit-content;" type="button" id="sbsp-steadfast-modal-send-order" class="button button-primary">Send To Steadfast</button>
                </div>
            </div>

        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        toastr.options = {
            "positionClass": "toast-top-right",
            "timeOut": "2000"
        };
    </script>


    <?php
}
