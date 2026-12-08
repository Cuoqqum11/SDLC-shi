<?php
$dbName = getenv("FOOD_DB_NAME") ?: "";
if (!str_contains($dbName, "phase2_")) {
    fwrite(
        STDERR,
        "Set FOOD_DB_NAME to a disposable database whose name contains phase2_.\n",
    );
    exit(2);
}
require __DIR__ . "/../includes/db.php";
putenv("VNPAY_TMN_CODE=PHASE2TEST");
putenv("VNPAY_HASH_SECRET=phase2-test-only-secret");
require_once __DIR__ . "/../includes/vnpay.php";
$checks = 0;
$exitCode = 0;
$createdOrders = [];
$createdUsers = [];
$createdRestaurants = [];
$createdMenus = [];
$token = bin2hex(random_bytes(4));
function check(bool $ok, string $label): void
{
    global $checks;
    $checks++;
    if (!$ok) {
        throw new RuntimeException("FAIL: " . $label);
    }
    echo "PASS: " . $label, PHP_EOL;
}
function make_user(
    mysqli $db,
    string $prefix,
    string $role,
    int $roleId,
    string $token,
    array &$ids,
): int {
    $name = $prefix . "_" . $token;
    $email = $name . "@example.test";
    $hash = password_hash("TestPassword!123", PASSWORD_DEFAULT);
    $s = $db->prepare(
        "INSERT INTO users(FullName,UserName,Email,Password,RoleID,IsActive) VALUES(?,?,?,?,?,1)",
    );
    $s->bind_param("ssssi", $name, $name, $email, $hash, $roleId);
    $s->execute();
    $id = $db->insert_id;
    $ids[] = $id;
    return $id;
}
function make_order(
    mysqli $db,
    int $customer,
    int $restaurant,
    int $menuId,
    string $paymentMethod = "Cash",
): int {
    $paymentStatus = $paymentMethod === "VNPAY" ? "Pending" : "Cash due";
    $s = $db->prepare(
        "INSERT INTO orders(customer_id,restaurant_id,status,subtotal,delivery_fee,total,payment_method,payment_status,delivery_address) VALUES(?,?,'Placed',59000,0,59000,?,?, '123 Testing Avenue')",
    );
    $s->bind_param("iiss", $customer, $restaurant, $paymentMethod, $paymentStatus);
    $s->execute();
    $id = $db->insert_id;
    $name = "Smoke test dish";
    $price = 59000;
    $qty = 1;
    $s = $db->prepare(
        "INSERT INTO order_items(order_id,menu_item_id,item_name,unit_price,quantity) VALUES(?,?,?,?,?)",
    );
    $s->bind_param("iisdi", $id, $menuId, $name, $price, $qty);
    $s->execute();
    $s = $db->prepare(
        "UPDATE menu_items SET stock=stock-1 WHERE id=? AND stock>0",
    );
    $s->bind_param("i", $menuId);
    $s->execute();
    return $id;
}
try {
    $seededMenus = (int) $conn
        ->query(
            "SELECT COUNT(*) n FROM restaurants r WHERE r.name IN ('Saigon Kitchen','Little Oven Pizza','Lantern Noodle House','Lotus Garden Kitchen','Street Burger Co.','Sweet Corner Cafe','Saigon Street Wok','Bep Nha Family Kitchen','Tokyo Bento House','Crispy Bird Chicken') AND (SELECT COUNT(*) FROM menu_items m WHERE m.restaurant_id=r.id)>=6",
        )
        ->fetch_assoc()["n"];
    check(
        $seededMenus === 10,
        "Schema includes ten demo restaurants with at least six dishes each",
    );
    $roles = [];
    foreach ($conn->query("SELECT RoleName,RoleID FROM roles") as $r) {
        $roles[$r["RoleName"]] = (int) $r["RoleID"];
    }
    $customer = make_user(
        $conn,
        "phase2_customer",
        "Customer",
        $roles["Customer"],
        $token,
        $createdUsers,
    );
    $customer2 = make_user(
        $conn,
        "phase2_customer2",
        "Customer",
        $roles["Customer"],
        $token,
        $createdUsers,
    );
    $owner = make_user(
        $conn,
        "phase2_owner",
        "Restaurant",
        $roles["Restaurant"],
        $token,
        $createdUsers,
    );
    $otherOwner = make_user(
        $conn,
        "phase2_other_owner",
        "Restaurant",
        $roles["Restaurant"],
        $token,
        $createdUsers,
    );
    $driver = make_user(
        $conn,
        "phase2_driver",
        "Driver",
        $roles["Driver"],
        $token,
        $createdUsers,
    );
    $driver2 = make_user(
        $conn,
        "phase2_driver2",
        "Driver",
        $roles["Driver"],
        $token,
        $createdUsers,
    );
    $admin = make_user(
        $conn,
        "phase2_admin",
        "Admin",
        $roles["Admin"],
        $token,
        $createdUsers,
    );
    $s = $conn->prepare(
        "INSERT INTO restaurants(owner_user_id,name,cuisine,address,delivery_fee,is_open,approval_status) VALUES(?,?,'Test kitchen','Testing address',0,1,'Approved')",
    );
    $rname = "Smoke kitchen " . $token;
    $s->bind_param("is", $owner, $rname);
    $s->execute();
    $restaurant = (int) $conn->insert_id;
    $createdRestaurants[] = $restaurant;
    $rname2 = "Other smoke kitchen " . $token;
    $s->bind_param("is", $otherOwner, $rname2);
    $s->execute();
    $otherRestaurant = (int) $conn->insert_id;
    $createdRestaurants[] = $otherRestaurant;
    $category = (int) $conn
        ->query("SELECT id FROM categories WHERE slug='popular' LIMIT 1")
        ->fetch_assoc()["id"];
    $dish = "Smoke food " . $token;
    $price = 59000;
    $stock = 10;
    $available = 1;
    $s = $conn->prepare(
        "INSERT INTO menu_items(restaurant_id,category_id,name,price,stock,is_available) VALUES(?,?,?,?,?,?)",
    );
    $s->bind_param(
        "iisdii",
        $restaurant,
        $category,
        $dish,
        $price,
        $stock,
        $available,
    );
    $s->execute();
    $menu = (int) $conn->insert_id;
    $createdMenus[] = $menu;
    $secondDish = "Smoke other food " . $token;
    $s->bind_param(
        "iisdii",
        $otherRestaurant,
        $category,
        $secondDish,
        $price,
        $stock,
        $available,
    );
    $s->execute();
    $secondMenu = (int) $conn->insert_id;
    $createdMenus[] = $secondMenu;
    $_SESSION["user_id"] = $customer;
    $_SESSION["username"] = "test";
    $_SESSION["full_name"] = "Smoke Customer";
    $_SESSION["role"] = "Customer";
    unset($_SESSION["user_id"]);
    $_SESSION["cart"] = [
        $menu => ["quantity" => 1, "restaurant_id" => $restaurant],
    ];
    check(
        !cart_add($conn, $menu, 1) && count(current_cart($conn)) === 0,
        "Guest cannot add food or read a guest cart",
    );
    unset($_SESSION["cart"]);
    $_SESSION["user_id"] = $customer;
    check(
        cart_add($conn, $menu, 4),
        "Customer can add available food to persistent cart",
    );
    check(
        (current_cart($conn)[$menu]["quantity"] ?? 0) === 4,
        "Customer can add a chosen quantity of one dish",
    );
    check(
        !cart_add($conn, $menu, 7) &&
            (current_cart($conn)[$menu]["quantity"] ?? 0) === 4,
        "Cart cannot exceed available stock",
    );
    check(cart_set($conn, $menu, 3, "Extra chili"), "Customer can update quantity and dish preferences");
    check(
        (current_cart($conn)[$menu]["item_preferences"] ?? "") === "Extra chili",
        "Dish preferences persist in the customer cart",
    );
    check(
        !cart_add($conn, $secondMenu, 1),
        "Cart rejects items from another restaurant",
    );
    check(cart_set($conn, $menu, 0), "Customer can remove an item from cart");
    check(
        count(current_cart($conn)) === 0,
        "Removing last item leaves an empty cart",
    );
    $stockBefore = (int) $conn
        ->query("SELECT stock FROM menu_items WHERE id=$menu")
        ->fetch_assoc()["stock"];
    $cancelOrder = make_order($conn, $customer, $restaurant, $menu);
    $createdOrders[] = $cancelOrder;
    check(
        !transition_order(
            $conn,
            $cancelOrder,
            $customer2,
            "Customer",
            "Cancelled",
            "wrong account",
        ),
        'Customer cannot cancel another customer\'s order',
    );
    check(
        !transition_order(
            $conn,
            $cancelOrder,
            $customer,
            "Customer",
            "Cancelled",
            "no",
        ),
        "Cancellation requires a meaningful reason",
    );
    check(
        transition_order(
            $conn,
            $cancelOrder,
            $customer,
            "Customer",
            "Cancelled",
            "Testing cancellation",
        ),
        "Customer can cancel before restaurant acceptance",
    );
    $stockAfter = (int) $conn
        ->query("SELECT stock FROM menu_items WHERE id=$menu")
        ->fetch_assoc()["stock"];
    check(
        $stockAfter === $stockBefore,
        "Cancellation restores the reserved stock exactly once",
    );
    check(
        !transition_order(
            $conn,
            $cancelOrder,
            $customer,
            "Customer",
            "Cancelled",
            "second cancellation",
        ),
        "Terminal order cannot be cancelled twice",
    );
    $vnpayOrder = make_order($conn, $customer, $restaurant, $menu, "VNPAY");
    $createdOrders[] = $vnpayOrder;
    $txnRef = "TEST" . $vnpayOrder . strtoupper(bin2hex(random_bytes(3)));
    $amount = 5900000;
    $s = $conn->prepare("INSERT INTO payment_transactions(order_id,txn_ref,amount) VALUES(?,?,?)");
    $s->bind_param("isi", $vnpayOrder, $txnRef, $amount);
    $s->execute();
    check(
        !transition_order($conn, $vnpayOrder, $owner, "Restaurant", "Accepted"),
        "Restaurant cannot accept an unpaid VNPay order",
    );
    $callback = [
        "vnp_TmnCode" => "PHASE2TEST",
        "vnp_TxnRef" => $txnRef,
        "vnp_Amount" => (string) $amount,
        "vnp_ResponseCode" => "00",
        "vnp_TransactionStatus" => "00",
        "vnp_TransactionNo" => "TESTTXN" . $vnpayOrder,
        "vnp_BankCode" => "VNPAYQR",
        "vnp_PayDate" => "20261202120000",
    ];
    $callback["vnp_SecureHash"] = vnpay_signature($callback);
    $callbackResult = vnpay_process_callback($conn, $callback);
    $paidStatus = $conn->query("SELECT payment_status FROM orders WHERE id=$vnpayOrder")->fetch_assoc()["payment_status"];
    check(
        $callbackResult["code"] === "00" && $paidStatus === "Paid",
        "Signed VNPay success callback marks its order paid",
    );
    check(
        vnpay_process_callback($conn, $callback)["code"] === "00",
        "Repeated VNPay callback is idempotent",
    );
    $callback["vnp_Amount"] = (string) ($amount + 100);
    $callback["vnp_SecureHash"] = vnpay_signature($callback);
    check(
        vnpay_process_callback($conn, $callback)["code"] === "04",
        "VNPay callback rejects a mismatched amount",
    );
    $stockBeforeDecline = (int) $conn
        ->query("SELECT stock FROM menu_items WHERE id=$menu")
        ->fetch_assoc()["stock"];
    $failedOrder = make_order($conn, $customer, $restaurant, $menu, "VNPAY");
    $createdOrders[] = $failedOrder;
    $failedRef = "FAIL" . $failedOrder . strtoupper(bin2hex(random_bytes(3)));
    $s = $conn->prepare("INSERT INTO payment_transactions(order_id,txn_ref,amount) VALUES(?,?,?)");
    $s->bind_param("isi", $failedOrder, $failedRef, $amount);
    $s->execute();
    $failedCallback = [
        "vnp_TmnCode" => "PHASE2TEST",
        "vnp_TxnRef" => $failedRef,
        "vnp_Amount" => (string) $amount,
        "vnp_ResponseCode" => "24",
        "vnp_TransactionStatus" => "02",
        "vnp_TransactionNo" => "",
    ];
    $failedCallback["vnp_SecureHash"] = vnpay_signature($failedCallback);
    vnpay_process_callback($conn, $failedCallback);
    $failedOrderState = $conn->query("SELECT status,payment_status FROM orders WHERE id=$failedOrder")->fetch_assoc();
    $stockAfterDecline = (int) $conn
        ->query("SELECT stock FROM menu_items WHERE id=$menu")
        ->fetch_assoc()["stock"];
    check(
        $failedOrderState["status"] === "Cancelled" &&
            $failedOrderState["payment_status"] === "Failed" &&
            $stockAfterDecline === $stockBeforeDecline,
        "Declined VNPay payment cancels its order and restores stock",
    );
    vnpay_process_callback($conn, $failedCallback);
    $stockAfterRetry = (int) $conn
        ->query("SELECT stock FROM menu_items WHERE id=$menu")
        ->fetch_assoc()["stock"];
    check($stockAfterRetry === $stockAfterDecline, "Repeated decline callback does not restore stock twice");
    $workflowOrder = make_order($conn, $customer, $restaurant, $menu);
    $createdOrders[] = $workflowOrder;
    check(
        !transition_order(
            $conn,
            $workflowOrder,
            $owner,
            "Restaurant",
            "Ready for pickup",
        ),
        "Restaurant cannot skip required order states",
    );
    check(
        !transition_order(
            $conn,
            $workflowOrder,
            $otherOwner,
            "Restaurant",
            "Accepted",
        ),
        'Restaurant cannot update another restaurant\'s order',
    );
    check(
        transition_order(
            $conn,
            $workflowOrder,
            $owner,
            "Restaurant",
            "Accepted",
        ),
        "Restaurant accepts its own order",
    );
    check(
        transition_order(
            $conn,
            $workflowOrder,
            $owner,
            "Restaurant",
            "Preparing",
        ),
        "Restaurant starts preparation",
    );
    check(
        transition_order(
            $conn,
            $workflowOrder,
            $owner,
            "Restaurant",
            "Ready for pickup",
        ),
        "Restaurant marks order ready",
    );
    check(
        claim_delivery($conn, $workflowOrder, $driver),
        "Courier can atomically claim a ready order",
    );
    check(
        !claim_delivery($conn, $workflowOrder, $driver2),
        "A second courier cannot claim the same order",
    );
    check(
        !transition_order(
            $conn,
            $workflowOrder,
            $driver2,
            "Driver",
            "Picked up",
        ),
        'Courier cannot update another courier\'s delivery',
    );
    check(
        transition_order($conn, $workflowOrder, $driver, "Driver", "Picked up"),
        "Assigned courier confirms pickup",
    );
    check(
        transition_order(
            $conn,
            $workflowOrder,
            $driver,
            "Driver",
            "On the way",
        ),
        "Courier advances delivery to on the way",
    );
    check(
        record_driver_location(
            $conn,
            $workflowOrder,
            $driver,
            10.7769,
            106.7009,
        ),
        "Courier can save valid GPS while delivery is active",
    );
    check(
        !record_driver_location($conn, $workflowOrder, $driver, 91, 181),
        "GPS input rejects out-of-range coordinates",
    );
    check(
        transition_order($conn, $workflowOrder, $driver, "Driver", "Delivered"),
        "Assigned courier completes delivery",
    );
    check(
        !record_driver_location($conn, $workflowOrder, $driver, 10.77, 106.7),
        "GPS updates stop after delivery is complete",
    );
    $review = 5;
    $comment = "Smoke-test review";
    $s = $conn->prepare(
        "INSERT INTO reviews(order_id,customer_id,restaurant_id,rating,comment) VALUES(?,?,?,?,?)",
    );
    $s->bind_param(
        "iiiis",
        $workflowOrder,
        $customer,
        $restaurant,
        $review,
        $comment,
    );
    $s->execute();
    check(
        (int) $conn
            ->query(
                "SELECT COUNT(*) n FROM reviews WHERE order_id=$workflowOrder",
            )
            ->fetch_assoc()["n"] === 1,
        "Completed order review is stored",
    );
    try {
        $s->execute();
        $duplicateReview = false;
    } catch (mysqli_sql_exception $e) {
        $duplicateReview = $e->getCode() === 1062;
    }
    check($duplicateReview, "One review per completed order is enforced");
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    $exitCode = 1;
} finally {
    if ($createdOrders) {
        $ids = implode(",", array_map("intval", $createdOrders));
        $conn->query("DELETE FROM orders WHERE id IN ($ids)");
    }
    foreach ($createdMenus as $id) {
        $id = (int) $id;
        $conn->query("DELETE FROM menu_items WHERE id=$id");
    }
    foreach ($createdRestaurants as $id) {
        $id = (int) $id;
        $conn->query("DELETE FROM restaurants WHERE id=$id");
    }
    foreach ($createdUsers as $id) {
        $id = (int) $id;
        $conn->query("DELETE FROM users WHERE UserID=$id");
    }
}
if (!empty($exitCode)) {
    exit(1);
}
echo "All $checks database/service checks passed.\n";
