<?php
// Nạp kết nối CSDL và các hàm xử lý luồng đơn hàng (workflow)
require dirname(__DIR__) . "/includes/db.php";
require_once dirname(__DIR__) . "/includes/workflows.php";

// Chỉ cho phép người dùng có vai trò "Driver" truy cập trang này
require_role(["Driver"]);
// Lấy thông tin tài khoản tài xế hiện tại
$me = user();
// =====================================================================
// 1. XỬ LÝ CÁC HÀNH ĐỘNG GỬI LÊN TỪ FORM (POST)
// =====================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Kiểm tra mã chống giả mạo yêu cầu (CSRF token)
    check_csrf();

    // Lấy ID đơn hàng hợp lệ (>= 0)
    $id = max(0, (int) ($_POST["order_id"] ?? 0));
    
    if (isset($_POST["claim"])) {
        // Tài xế nhận đơn đang sẵn sàng giao
        $ok = claim_delivery($conn, $id, $me["id"]);
        flash(
            $ok
                ? "Delivery assigned to you."
                : "This delivery is already assigned or is no longer ready.",
            $ok ? "success" : "warning",
        );
    } elseif (isset($_POST["release"])) {
        // Tài xế hủy nhận đơn (chỉ áp dụng khi chưa lấy hàng)
        $ok = release_delivery($conn, $id, $me["id"]);
        flash(
            $ok
                ? "Delivery returned to the available list."
                : "Only an assigned, not-yet-picked-up order can be released.",
            $ok ? "success" : "warning",
        );
    } elseif (isset($_POST["picked_up"])) {
        // Xác nhận đã lấy hàng tại nhà hàng
        $ok = transition_order($conn, $id, $me["id"], "Driver", "Picked up");
        flash(
            $ok ? "Pickup confirmed." : "That status change is not allowed.",
            $ok ? "success" : "warning",
        );
    } elseif (isset($_POST["on_the_way"])) {
        // Cập nhật trạng thái đang trên đường giao hàng
        $ok = transition_order($conn, $id, $me["id"], "Driver", "On the way");
        flash(
            $ok
                ? "Delivery marked on the way."
                : "That status change is not allowed.",
            $ok ? "success" : "warning",
        );
    } elseif (isset($_POST["deliver"])) {
        // Xác nhận đã giao hàng thành công
        $ok = transition_order($conn, $id, $me["id"], "Driver", "Delivered");
        flash(
            $ok ? "Delivery completed." : "That status change is not allowed.",
            $ok ? "success" : "warning",
        );
    } elseif (isset($_POST["location"])) {
        // Cập nhật tọa độ GPS thủ công (nếu có gửi từ form)
        $lat = filter_var($_POST["latitude"] ?? null, FILTER_VALIDATE_FLOAT);
        $lng = filter_var($_POST["longitude"] ?? null, FILTER_VALIDATE_FLOAT);
        if ($lat === false || $lng === false) {
            flash("The GPS coordinates were not valid.", "error");
        } else {
            flash(
                record_driver_location(
                    $conn,
                    $id,
                    $me["id"],
                    (float) $lat,
                    (float) $lng,
                )
                    ? "Location updated."
                    : "Location updates stop after a delivery is completed.",
                "warning",
            );
        }
    }

    // Chuyển hướng lại trang để tránh gửi lại form khi F5 (PRG pattern)
    header("Location: courier.php");
    exit();
}

// =====================================================================
// 2. THỐNG KÊ SỐ LƯỢNG ĐƠN HÀNG CỦA TÀI XẾ
// =====================================================================

// Số đơn đã giao thành công
$s = $conn->prepare(
    "SELECT COUNT(*) n FROM orders WHERE driver_id=? AND status='Delivered'",
);
$s->bind_param("i", $me["id"]);
$s->execute();
$completed = (int) $s->get_result()->fetch_assoc()["n"];

// Số đơn đang giao (đã lấy hàng hoặc đang trên đường giao)
$s = $conn->prepare(
    "SELECT COUNT(*) n FROM orders WHERE driver_id=? AND status IN ('Picked up','On the way')",
);
$s->bind_param("i", $me["id"]);
$s->execute();
$active = (int) $s->get_result()->fetch_assoc()["n"];

// Số đơn đã nhận nhưng chưa lấy hàng
$s = $conn->prepare(
    "SELECT COUNT(*) n FROM orders WHERE driver_id=? AND status='Ready for pickup'",
);
$s->bind_param("i", $me["id"]);
$s->execute();
$assigned = (int) $s->get_result()->fetch_assoc()["n"];

// Số đơn đang mở, sẵn sàng để tài xế nhận
$available = (int) $conn
    ->query(
        "SELECT COUNT(*) n FROM orders WHERE status='Ready for pickup' AND driver_id IS NULL",
    )
    ->fetch_assoc()["n"];

// =====================================================================
// 3. LẤY DANH SÁCH ĐƠN KHẢ DỤNG VÀ ĐƠN CỦA TÀI XẾ HIỆN TẠI
// =====================================================================
$s = $conn->prepare(
    "SELECT o.*,r.name restaurant,r.address restaurant_address,r.phone restaurant_phone,u.FullName customer_name,u.PhoneNumber customer_phone,(SELECT dl.recorded_at FROM delivery_locations dl WHERE dl.order_id=o.id ORDER BY dl.recorded_at DESC LIMIT 1) location_updated FROM orders o JOIN restaurants r ON r.id=o.restaurant_id JOIN users u ON u.UserID=o.customer_id WHERE (o.status='Ready for pickup' AND o.driver_id IS NULL) OR (o.driver_id=? AND o.status IN ('Ready for pickup','Picked up','On the way','Delivered')) ORDER BY (o.driver_id=?) DESC,o.created_at DESC",
);
$s->bind_param("ii", $me["id"], $me["id"]);
$s->execute();
$jobs = $s->get_result();

// Lấy thông báo flash (nếu có) sau khi redirect
$message = take_flash();

// Bắt đầu render layout giao diện trang courier
page_start("Courier deliveries", "courier");
?>

<!-- Bảng hướng dẫn quy trình theo vai trò Driver -->
<?php role_workflow_panel("Driver"); ?>

<!-- Phần chào mừng và tổng quan -->
<section class="dashboard-hero"><h2>Make every delivery count.</h2><p>Claim a ready order, keep the customer updated and finish safely.</p></section><div class="stats-grid"><div class="stat-card"><span class="stat-icon">◎</span><div class="stat-label">Available now</div><div class="stat-value"><?= $available ?></div></div><div class="stat-card"><span class="stat-icon">↗</span><div class="stat-label">Assigned</div><div class="stat-value"><?= $assigned ?></div></div><div class="stat-card"><span class="stat-icon">↻</span><div class="stat-label">Active deliveries</div><div class="stat-value"><?= $active ?></div></div><div class="stat-card"><span class="stat-icon">✓</span><div class="stat-label">Completed</div><div class="stat-value"><?= $completed ?></div></div></div><p class="help-text">Earnings are not calculated in this version because a courier pay rate has not been defined.</p>
<section class="section" id="deliveries"><div class="section-heading"><div><p class="eyebrow">YOUR WORK QUEUE</p><h2>Delivery opportunities & assignments</h2></div><a href="account.php">Edit profile →</a></div><?php
if ($message): ?><div class="flash flash-success" role="status"><?= h(
    $message["message"],
) ?></div><?php endif;
if (
    !$jobs->num_rows
): ?><div class="empty-state"><strong>No deliveries at the moment</strong>When a restaurant marks an order ready, it will appear here.</div><?php else: ?><div class="stack"><?php while (
    $o = $jobs->fetch_assoc()
):
    $mine =
        (int) $o["driver_id"] ===
        (int) $me[
            "id"
        ]; ?><article class="panel"><div class="row"><div><p class="eyebrow"><?= $mine
    ? "YOUR DELIVERY"
    : "AVAILABLE DELIVERY" ?></p><h2>Order #<?= $o["id"] ?> · <?= h(
     $o["restaurant"],
 ) ?></h2></div><span class="badge <?= $o["status"] === "Delivered"
    ? "badge-good"
    : ($o["status"] === "On the way"
        ? "badge-warn"
        : "") ?>"><?= h(
    $o["status"],
) ?></span></div><div class="two-col"><div><p><strong>Pickup</strong><br><?= h(
    $o["restaurant_address"],
) .
    ($o["restaurant_phone"]
        ? " · " . h($o["restaurant_phone"])
        : "") ?></p><?php if ($mine): ?><p><strong>Deliver to <?= h(
    $o["recipient_name"] ?: $o["customer_name"],
) ?></strong><br><?= h($o["delivery_address"]) ?><br><?= h(
    $o["recipient_phone"] ?: $o["customer_phone"],
) ?></p><?php else: ?><p><strong>Delivery destination</strong><br>Recipient details are shown after you accept.</p><?php endif; ?><p class="muted small">Order total: <?= money(
    $o["total"],
) ?> · <?= h($o["payment_method"]) ?></p></div><div><?php
if (
    !$mine
): ?><form method="post"><?php csrf_field(); ?><input type="hidden" name="order_id" value="<?= $o[
    "id"
] ?>"><button class="button delivery-action" name="claim" data-confirm="Accept delivery #<?= $o[
    "id"
] ?>?">Accept delivery</button></form><?php elseif (
    $o["status"] === "Ready for pickup"
): ?><div class="row"><form method="post"><?php csrf_field(); ?><input type="hidden" name="order_id" value="<?= $o[
    "id"
] ?>"><button class="button delivery-action" name="picked_up">Mark picked up</button></form><form method="post"><?php csrf_field(); ?><input type="hidden" name="order_id" value="<?= $o[
    "id"
] ?>"><button class="button button-quiet" name="release" data-confirm="Return this delivery to the available list?">Release</button></form></div><?php elseif (
    in_array($o["status"], ["Picked up", "On the way"], true)
):
    if (
        $o["status"] === "Picked up"
    ): ?><form method="post" class="row"><?php csrf_field(); ?><input type="hidden" name="order_id" value="<?= $o[
    "id"
] ?>"><button class="button button-quiet" name="on_the_way">Mark on the way</button></form><?php endif; ?><form method="post" class="row"><?php csrf_field(); ?><input type="hidden" name="order_id" value="<?= $o[
    "id"
] ?>"><button class="button delivery-action" name="deliver" data-confirm="Mark this delivery complete?">Complete delivery</button></form><button class="button button-quiet" type="button" data-location-order="<?= $o[
    "id"
] ?>">Start live GPS sharing</button><p class="small muted" data-order-gps-status="<?= $o[
    "id"
] ?>">GPS sharing runs only while you choose to share on this page.</p><?php
elseif (
    $o["status"] === "Delivered"
): ?><p class="badge badge-good">Delivered</p><?php endif;
if (
    $mine &&
    $o["location_updated"]
): ?><p class="small muted">Last GPS update: <?= h(
    $o["location_updated"],
) ?></p><?php endif;
?></div></div></article><?php
endwhile; ?></div><?php endif;
?></section>
<!-- Ghi chú về cơ chế chia sẻ vị trí -->
<section class="panel"><h2>Live location sharing</h2><p class="muted">Choose Start to share GPS while this page is open and the delivery is active. Stop sharing at any time. HTTPS is required outside localhost.</p></section>
<script>
// Lắng nghe sự kiện bật/tắt chia sẻ vị trí GPS cho từng đơn hàng    
document.querySelectorAll('[data-location-order]').forEach(button => {
    let watcher = null;    // ID theo dõi vị trí của Geolocation API
    let lastSent = 0;      // Timestamp lần gần nhất gửi tọa độ lên server
    const status = document.querySelector('[data-order-gps-status="' + button.dataset.locationOrder + '"]');
    button.addEventListener('click', () => {
        // Nếu đang bật theo dõi GPS -> dừng lại và reset giao diện nút
        if (watcher !== null) {
            navigator.geolocation.clearWatch(watcher);
            watcher = null;
            button.textContent = 'Start live GPS sharing';
            status.textContent = 'GPS sharing stopped.';
            return;
        }
        // Kiểm tra trình duyệt có hỗ trợ định vị hay không
        if (!navigator.geolocation) { status.textContent = 'This browser does not provide location services.'; return; }
        button.textContent = 'Stop GPS sharing';
        status.textContent = 'Requesting location permission…';
        // Bắt đầu theo dõi vị trí liên tục
        watcher = navigator.geolocation.watchPosition(async position => {
            // Giới hạn tần suất gửi lên server: tối thiểu 10 giây/lần
            if (Date.now() - lastSent < 10000) return;
            lastSent = Date.now();
            const body = new URLSearchParams({csrf: '<?= h(csrf_token()) ?>', order_id: button.dataset.locationOrder, latitude: position.coords.latitude, longitude: position.coords.longitude});
            try {
                const response = await fetch('delivery_location.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded','Accept':'application/json'}, body:body, cache:'no-store'});
                const result = await response.json();
                status.textContent = result.ok ? 'Live GPS updated at ' + new Date().toLocaleTimeString() + '.' : result.message;
            } catch (_) { status.textContent = 'Connection lost; the next GPS reading will retry.'; }
        }, error => {
            // Xử lý khi bị từ chối quyền truy cập vị trí hoặc lỗi định vị
            status.textContent = error.code === 1 ? 'Location permission was denied.' : 'Could not get a location fix.';
            if (watcher !== null) navigator.geolocation.clearWatch(watcher);
            watcher = null;
            button.textContent = 'Start live GPS sharing';
        }, {enableHighAccuracy:true, timeout:15000, maximumAge:5000});
    });
});
</script><?php 
// Kết thúc layout giao diện trang
page_end();
