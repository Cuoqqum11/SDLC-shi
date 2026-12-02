<?php

declare(strict_types=1);

$requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/";
$relativePath = trim($requestPath, "/");
$publicRoutes = [
    "account.php",
    "courier.php",
    "delivery_location.php",
    "index.php",
    "login.php",
    "logout.php",
    "notifications.php",
    "order_detail.php",
    "orders.php",
    "register.php",
    "restaurant_apply.php",
    "restaurant_detail.php",
    "restaurant.php",
    "vnpay_ipn.php",
    "vnpay_return.php",
];

if ($relativePath === "") {
    $relativePath = "index.php";
}

if (in_array($relativePath, $publicRoutes, true)) {
    require __DIR__ . "/" . $relativePath;
    return true;
}

$projectRoot = realpath(dirname(__DIR__));
$requestedFile = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . $relativePath);
if (
    $requestedFile !== false &&
    $projectRoot !== false &&
    str_starts_with($requestedFile, $projectRoot . DIRECTORY_SEPARATOR) &&
    (is_file($requestedFile) || is_dir($requestedFile))
) {
    return false;
}

http_response_code(404);
echo "Not found";
