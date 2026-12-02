<?php
require dirname(__DIR__) . "/includes/db.php";
require_once dirname(__DIR__) . "/includes/vnpay.php";
header("Content-Type: application/json; charset=utf-8");
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode(["RspCode" => "99", "Message" => "Method not allowed"]);
    exit();
}
$result = vnpay_process_callback($conn, $_GET);
echo json_encode(["RspCode" => $result["code"], "Message" => $result["message"]]);
