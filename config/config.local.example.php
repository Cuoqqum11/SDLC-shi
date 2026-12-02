<?php
// Copy this file to ../config.local.php and enter credentials issued to your VNPay merchant account.
// config.local.php in the project root is ignored by Git. Do not commit real values.
return [
    "VNPAY_TMN_CODE" => "YOUR_SANDBOX_TMN_CODE",
    "VNPAY_HASH_SECRET" => "YOUR_SANDBOX_HASH_SECRET",
    "VNPAY_PAYMENT_URL" => "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html",
    "VNPAY_RETURN_URL" => "http://localhost/milk_products/vnpay_return.php",
];
