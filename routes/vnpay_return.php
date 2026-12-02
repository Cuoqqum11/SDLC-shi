<?php
require dirname(__DIR__) . "/includes/db.php";
require_once dirname(__DIR__) . "/includes/vnpay.php";
$result = vnpay_process_callback($conn, $_GET);
$reference = (string) ($_GET["vnp_TxnRef"] ?? "");
$orderId = 0;
if ($reference !== "") {
    $stmt = $conn->prepare("SELECT order_id FROM payment_transactions WHERE txn_ref=?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $orderId = (int) ($stmt->get_result()->fetch_assoc()["order_id"] ?? 0);
}
page_start("VNPay result");
?><section class="panel section"><h1><?= $result["code"] === "00" ? "Payment result received" : "Payment could not be confirmed" ?></h1><p><?= $result["code"] === "00" ? "Your order payment status has been updated." : "We could not verify this payment response. Check your order before trying again." ?></p><?php if ($orderId): ?><a class="button" href="order_detail.php?id=<?= $orderId ?>">View order #<?= $orderId ?></a><?php else: ?><a class="button" href="orders.php">Return to your orders</a><?php endif; ?><p class="small muted">The server notification is the authoritative payment confirmation.</p></section><?php page_end();
