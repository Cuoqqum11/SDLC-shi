<?php

declare(strict_types=1);

$requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH) ?: "/";
$requestPath = "/" . ltrim(rawurldecode($requestPath), "/");

if ($requestPath === "/health") {
    header("Content-Type: text/plain; charset=utf-8");
    echo "ok";
    return;
}

$routes = [
    "/" => "routes/index.php",
    "/index.php" => "routes/index.php",
    "/account.php" => "routes/account.php",
    "/courier.php" => "routes/courier.php",
    "/delivery_location.php" => "routes/delivery_location.php",
    "/login.php" => "routes/login.php",
    "/logout.php" => "routes/logout.php",
    "/notifications.php" => "routes/notifications.php",
    "/order_detail.php" => "routes/order_detail.php",
    "/orders.php" => "routes/orders.php",
    "/register.php" => "routes/register.php",
    "/restaurant_apply.php" => "routes/restaurant_apply.php",
    "/restaurant_detail.php" => "routes/restaurant_detail.php",
    "/restaurant.php" => "routes/restaurant.php",
    "/vnpay_ipn.php" => "routes/vnpay_ipn.php",
    "/vnpay_return.php" => "routes/vnpay_return.php",
    "/admin" => "admin/index.php",
    "/admin/" => "admin/index.php",
    "/admin/index.php" => "admin/index.php",
    "/admin/export.php" => "admin/export.php",
    "/admin/orders.php" => "admin/orders.php",
    "/admin/reports.php" => "admin/reports.php",
    "/admin/restaurants.php" => "admin/restaurants.php",
    "/admin/users.php" => "admin/users.php",
    "/restaurant/export.php" => "restaurant/export.php",
];

$script = $routes[$requestPath] ?? null;
if ($script === null) {
    http_response_code(404);
    echo "Not found";
    return;
}

$_SERVER["PHP_SELF"] = $requestPath;
require dirname(__DIR__) . "/" . $script;
