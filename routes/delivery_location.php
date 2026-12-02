<?php
require dirname(__DIR__) . "/includes/db.php";
header("Cache-Control: no-store, private");
header("Content-Type: application/json; charset=utf-8");
$me = user();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$me || $me["role"] !== "Driver") {
        http_response_code(403);
        echo json_encode(["ok" => false, "message" => "Courier access required."]);
        exit();
    }
    try {
        check_csrf();
    } catch (Throwable $e) {
        http_response_code(419);
        echo json_encode(["ok" => false, "message" => "Session expired. Refresh the page."]);
        exit();
    }
    $orderId = max(0, (int) ($_POST["order_id"] ?? 0));
    $latitude = filter_var($_POST["latitude"] ?? null, FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_POST["longitude"] ?? null, FILTER_VALIDATE_FLOAT);
    if ($latitude === false || $longitude === false) {
        http_response_code(422);
        echo json_encode(["ok" => false, "message" => "Invalid GPS coordinates."]);
        exit();
    }
    $ok = record_driver_location($conn, $orderId, $me["id"], (float) $latitude, (float) $longitude);
    echo json_encode(["ok" => $ok, "message" => $ok ? "Location updated." : "Delivery is not active or assigned to you."]);
    exit();
}
if ($_SERVER["REQUEST_METHOD"] !== "GET" || !$me || $me["role"] !== "Customer") {
    http_response_code(403);
    echo json_encode(["error" => "Customer access required."]);
    exit();
}
$orderId = max(0, (int) ($_GET["order_id"] ?? 0));
$stmt = $conn->prepare("SELECT id,driver_id FROM orders WHERE id=? AND customer_id=? AND status IN ('Picked up','On the way')");
$stmt->bind_param("ii", $orderId, $me["id"]);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
if (!$order || !$order["driver_id"]) {
    http_response_code(404);
    echo json_encode(["error" => "Active delivery not found."]);
    exit();
}
$stmt = $conn->prepare("SELECT latitude,longitude,recorded_at FROM delivery_locations WHERE order_id=? AND driver_id=? ORDER BY recorded_at DESC,id DESC LIMIT 1");
$stmt->bind_param("ii", $orderId, $order["driver_id"]);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_assoc() ?: ["latitude" => null]);
