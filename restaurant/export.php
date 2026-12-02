<?php
require dirname(__DIR__) . "/includes/db.php";
require_role(["Restaurant"]);
$me = user();
$stmt = $conn->prepare("SELECT id,name FROM restaurants WHERE owner_user_id=? ORDER BY id LIMIT 1");
$stmt->bind_param("i", $me["id"]);
$stmt->execute();
$restaurant = $stmt->get_result()->fetch_assoc();
if (!$restaurant) {
    http_response_code(403);
    exit("Restaurant access is not configured for this account.");
}
$from = $_GET["from"] ?? date("Y-m-d", strtotime("-29 days"));
$to = $_GET["to"] ?? date("Y-m-d");
$validDate = static fn($value) => is_string($value) &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) &&
    DateTimeImmutable::createFromFormat("!Y-m-d", $value)?->format("Y-m-d") === $value;
if (!$validDate($from) || !$validDate($to) || $from > $to || (strtotime($to) - strtotime($from)) > 366 * 86400) {
    http_response_code(422);
    exit("Choose valid dates with a range no longer than one year.");
}
$stmt = $conn->prepare(
    "SELECT o.id,o.created_at,o.status,o.payment_method,o.payment_status,o.subtotal,o.delivery_fee,o.total,COUNT(oi.id) item_count,o.delivery_address FROM orders o LEFT JOIN order_items oi ON oi.order_id=o.id WHERE o.restaurant_id=? AND o.status='Delivered' AND DATE(o.created_at) BETWEEN ? AND ? AND (o.payment_method<>'VNPAY' OR o.payment_status='Paid') GROUP BY o.id ORDER BY o.created_at DESC",
);
$stmt->bind_param("iss", $restaurant["id"], $from, $to);
$stmt->execute();
$rows = $stmt->get_result();
header("Content-Type: text/csv; charset=utf-8");
header('Content-Disposition: attachment; filename="mealdash-sales-' . $from . '-to-' . $to . '.csv"');
header("Cache-Control: no-store, private");
$output = fopen("php://output", "wb");
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ["Order ID", "Delivered at", "Status", "Payment method", "Payment status", "Subtotal VND", "Delivery fee VND", "Total VND", "Item lines", "Delivery address"]);
while ($row = $rows->fetch_assoc()) {
    $values = array_values($row);
    foreach ($values as &$value) {
        if (is_string($value) && preg_match('/^[=+@\-\t\r]/', $value)) {
            $value = "'" . $value;
        }
    }
    unset($value);
    fputcsv($output, $values);
}
fclose($output);
