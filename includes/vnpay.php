<?php

function vnpay_config(): array
{
    static $config;
    if ($config !== null) {
        return $config;
    }

    $localFile = dirname(__DIR__) . "/config.local.php";
    $local = is_file($localFile) ? require $localFile : [];
    if (!is_array($local)) {
        $local = [];
    }

    $config = [
        "tmn_code" => getenv("VNPAY_TMN_CODE") ?: ($local["VNPAY_TMN_CODE"] ?? ""),
        "hash_secret" => getenv("VNPAY_HASH_SECRET") ?: ($local["VNPAY_HASH_SECRET"] ?? ""),
        "payment_url" => getenv("VNPAY_PAYMENT_URL")
            ?: ($local["VNPAY_PAYMENT_URL"] ?? "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html"),
        "return_url" => getenv("VNPAY_RETURN_URL")
            ?: ($local["VNPAY_RETURN_URL"] ?? "http://localhost/milk_products/vnpay_return.php"),
    ];

    return $config;
}

function vnpay_is_configured(): bool
{
    $config = vnpay_config();
    return $config["tmn_code"] !== "" && $config["hash_secret"] !== "";
}

function vnpay_signing_data(array $params): string
{
    unset($params["vnp_SecureHash"], $params["vnp_SecureHashType"]);
    ksort($params, SORT_STRING);

    $parts = [];
    foreach ($params as $key => $value) {
        if (str_starts_with((string) $key, "vnp_")) {
            $parts[] = urlencode((string) $key) . "=" . urlencode((string) $value);
        }
    }

    return implode("&", $parts);
}

function vnpay_signature(array $params, ?string $secret = null): string
{
    $secret ??= vnpay_config()["hash_secret"];
    return hash_hmac("sha512", vnpay_signing_data($params), $secret);
}

function vnpay_verify_signature(array $params): bool
{
    $received = strtolower((string) ($params["vnp_SecureHash"] ?? ""));
    if ($received === "" || !vnpay_is_configured()) {
        return false;
    }

    return hash_equals($received, vnpay_signature($params));
}

function vnpay_create_payment_url(
    string $txnRef,
    int $amountVnd,
    string $ipAddress,
    string $bankCode = "",
): string {
    $config = vnpay_config();
    if (!vnpay_is_configured()) {
        throw new RuntimeException("VNPay sandbox credentials are not configured.");
    }
    if ($amountVnd < 1000 || $amountVnd > 999999999) {
        throw new RuntimeException("The order total is outside VNPay's supported amount range.");
    }

    $now = new DateTimeImmutable("now", new DateTimeZone("Asia/Ho_Chi_Minh"));
    $params = [
        "vnp_Version" => "2.1.0",
        "vnp_Command" => "pay",
        "vnp_TmnCode" => $config["tmn_code"],
        "vnp_Amount" => (string) ($amountVnd * 100),
        "vnp_CurrCode" => "VND",
        "vnp_TxnRef" => $txnRef,
        "vnp_OrderInfo" => "MealDash order " . $txnRef,
        "vnp_OrderType" => "other",
        "vnp_Locale" => "vn",
        "vnp_ReturnUrl" => $config["return_url"],
        "vnp_IpAddr" => substr($ipAddress ?: "127.0.0.1", 0, 45),
        "vnp_CreateDate" => $now->format("YmdHis"),
        "vnp_ExpireDate" => $now->modify("+15 minutes")->format("YmdHis"),
    ];

    if (in_array($bankCode, ["VNPAYQR", "VNBANK", "INTCARD"], true)) {
        $params["vnp_BankCode"] = $bankCode;
    }

    $query = vnpay_signing_data($params);
    $query .= "&vnp_SecureHash=" . hash_hmac("sha512", $query, $config["hash_secret"]);

    return $config["payment_url"] . "?" . $query;
}

function vnpay_process_callback(mysqli $conn, array $params): array
{
    if (!vnpay_verify_signature($params)) {
        return ["code" => "97", "message" => "Invalid signature"];
    }

    $config = vnpay_config();
    if (!hash_equals($config["tmn_code"], (string) ($params["vnp_TmnCode"] ?? ""))) {
        return ["code" => "97", "message" => "Merchant code mismatch"];
    }

    $txnRef = (string) ($params["vnp_TxnRef"] ?? "");
    $responseCode = (string) ($params["vnp_ResponseCode"] ?? "");
    $transactionStatus = (string) ($params["vnp_TransactionStatus"] ?? "");
    $providerTxn = (string) ($params["vnp_TransactionNo"] ?? "");
    $bankCode = substr((string) ($params["vnp_BankCode"] ?? ""), 0, 30);
    $payDate = substr((string) ($params["vnp_PayDate"] ?? ""), 0, 20);

    if ($txnRef === "" || !ctype_digit((string) ($params["vnp_Amount"] ?? ""))) {
        return ["code" => "99", "message" => "Invalid payment data"];
    }

    $conn->begin_transaction();
    try {
        $s = $conn->prepare(
            "SELECT p.*,o.total,o.status order_status,o.payment_status,o.payment_method,o.customer_id,o.restaurant_id FROM payment_transactions p JOIN orders o ON o.id=p.order_id WHERE p.txn_ref=? FOR UPDATE",
        );
        $s->bind_param("s", $txnRef);
        $s->execute();
        $payment = $s->get_result()->fetch_assoc();
        if (!$payment) {
            $conn->rollback();
            return ["code" => "01", "message" => "Payment reference not found"];
        }

        $amount = (int) $params["vnp_Amount"];
        $expectedAmount = (int) round((float) $payment["total"] * 100);
        if ($amount !== (int) $payment["amount"] || $amount !== $expectedAmount) {
            $conn->rollback();
            return ["code" => "04", "message" => "Payment amount mismatch"];
        }

        if ($payment["status"] !== "Initiated") {
            $conn->commit();
            return ["code" => "00", "message" => "Payment already confirmed"];
        }

        if ($payment["payment_method"] !== "VNPAY") {
            $conn->rollback();
            return ["code" => "01", "message" => "Order payment method mismatch"];
        }

        $success = $responseCode === "00" && $transactionStatus === "00";
        $paymentState = $success ? "Paid" : "Failed";
        $s = $conn->prepare(
            "UPDATE payment_transactions SET status=?,provider_transaction_no=NULLIF(?,''),response_code=?,transaction_status=?,bank_code=NULLIF(?,''),pay_date=NULLIF(?,'' ) WHERE id=? AND status='Initiated'",
        );
        $s->bind_param(
            "ssssssi",
            $paymentState,
            $providerTxn,
            $responseCode,
            $transactionStatus,
            $bankCode,
            $payDate,
            $payment["id"],
        );
        $s->execute();

        if ($success) {
            $paidStatus = $payment["order_status"] === "Cancelled"
                ? "Refund pending"
                : "Paid";
            $orderId = (int) $payment["order_id"];
            $s = $conn->prepare(
                "UPDATE orders SET payment_status=? WHERE id=? AND payment_method='VNPAY' AND payment_status='Pending'",
            );
            $s->bind_param("si", $paidStatus, $orderId);
            $s->execute();
            if ($s->affected_rows === 1) {
                notify_user(
                    $conn,
                    (int) $payment["customer_id"],
                    "Payment confirmed",
                    $paidStatus === "Refund pending"
                        ? "VNPay received payment after this order was cancelled. An administrator must refund it through the VNPay merchant portal."
                        : "VNPay confirmed payment for order #" . $orderId . ".",
                    "order_detail.php?id=" . $orderId,
                );
                $s = $conn->prepare("SELECT owner_user_id FROM restaurants WHERE id=?");
                $s->bind_param("i", $payment["restaurant_id"]);
                $s->execute();
                $owner = $s->get_result()->fetch_assoc();
                if ($owner && $owner["owner_user_id"]) {
                    notify_user(
                        $conn,
                        (int) $owner["owner_user_id"],
                        "Paid order ready for review",
                        "VNPay confirmed payment for order #" . $orderId . ".",
                        "restaurant.php#orders",
                    );
                }
            }
        } else {
            $failed = "Failed";
            $orderId = (int) $payment["order_id"];
            $s = $conn->prepare(
                "UPDATE orders SET payment_status=?,status=IF(status='Placed','Cancelled',status),cancellation_reason=IF(status='Placed','VNPay payment was not completed.',cancellation_reason) WHERE id=? AND payment_method='VNPAY' AND payment_status='Pending'",
            );
            $s->bind_param("si", $failed, $orderId);
            $s->execute();
            if ($s->affected_rows === 1 && $payment["order_status"] === "Placed") {
                restore_order_stock($conn, $orderId);
                record_status(
                    $conn,
                    $orderId,
                    (int) $payment["customer_id"],
                    "Cancelled",
                    "VNPay payment was not completed.",
                );
            }
        }

        $conn->commit();
        return ["code" => "00", "message" => $success ? "Confirm Success" : "Payment declined"];
    } catch (Throwable $e) {
        $conn->rollback();
        error_log("VNPay callback processing failed: " . $e->getMessage());
        return ["code" => "99", "message" => "Unable to process payment callback"];
    }
}
