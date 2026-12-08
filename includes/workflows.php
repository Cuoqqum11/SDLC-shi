<?php

function role_workflow_panel(string $role): void
{
    $workflows = [
        "Customer" => [
            "title" => "Quick ordering guide",
            "summary" => "Browse menus while signed out. Sign in as a Customer before adding food or checking out.",
            "steps" => [
                ["Sign in or register", "A Customer account is required before adding food.", "login.php", "Sign in"],
                ["Choose food and quantity", "Pick an open restaurant, then choose 1–99 units within available stock.", "index.php", "Browse restaurants"],
                ["Review and check out", "Confirm dish preferences, address and payment method in your cart.", "orders.php#cart", "Open cart"],
                ["Follow the delivery", "Track order status and view courier GPS after pickup and assignment.", "orders.php", "View orders"],
                ["Review the meal", "After delivery, leave a rating and review on the restaurant page.", "orders.php", "Find delivered orders"],
            ],
        ],
        "Restaurant" => [
            "title" => "Restaurant owner workflow",
            "summary" => "Keep the listing accurate and move each paid order through the kitchen in sequence.",
            "steps" => [
                ["Apply and get approved", "Submit your restaurant through Account; an Admin must approve it before Studio access.", "restaurant_apply.php", "Restaurant application"],
                ["Keep your shop current", "Update hours, accepting-orders status, menu descriptions, prices and stock.", "restaurant.php#menu", "Manage menu"],
                ["Prepare incoming orders", "Review customer and dish notes, then use Accepted → Preparing → Ready for pickup.", "restaurant.php#orders", "Manage orders"],
                ["Review performance", "Check delivered revenue and best sellers, then export a sales CSV.", "restaurant.php#sales-analytics", "View sales"],
            ],
        ],
        "Driver" => [
            "title" => "Courier workflow",
            "summary" => "Only claim work you can complete; share GPS only while you choose to.",
            "steps" => [
                ["Claim a ready delivery", "Accept an unassigned order marked Ready for pickup.", "courier.php#deliveries", "View deliveries"],
                ["Confirm pickup", "After collecting the sealed order, mark it Picked up.", "courier.php#deliveries", "Open delivery queue"],
                ["Share location on the trip", "Mark On the way and optionally start browser GPS sharing while this page is open.", "courier.php#deliveries", "Update delivery"],
                ["Finish the handoff", "Deliver to the saved address and only then mark the order Delivered.", "courier.php#deliveries", "Complete delivery"],
            ],
        ],
        "Admin" => [
            "title" => "Admin workflow",
            "summary" => "Review partners, assign least-privilege roles and resolve order issues with an audit reason.",
            "steps" => [
                ["Review restaurant applications", "Check the submitted restaurant details and approve, reject or suspend the partner.", "restaurants.php", "Review restaurants"],
                ["Assign account roles", "Give Restaurant and Driver access only to approved owners and assigned couriers.", "users.php", "Manage users"],
                ["Oversee orders", "Inspect payment and status history; record a clear reason for any override.", "orders.php", "Review orders"],
                ["Review and export reports", "Use platform metrics and CSV exports; reconcile VNPay refunds in the provider portal.", "reports.php", "Open reports"],
            ],
        ],
    ];

    if (!isset($workflows[$role])) {
        return;
    }

    $workflow = $workflows[$role];
    if ($role === "Customer") {
        ?>
        <details class="customer-order-guide">
            <summary><strong>New to MealDash?</strong> See the quick ordering guide</summary>
            <p class="muted"><?= h($workflow["summary"]) ?></p>
            <ol class="role-workflow__steps">
                <?php foreach ($workflow["steps"] as $index => [$title, $description, $href, $linkText]): ?>
                    <li>
                        <span class="badge">Step <?= $index + 1 ?></span>
                        <h3><?= h($title) ?></h3>
                        <p><?= h($description) ?></p>
                        <a href="<?= h($href) ?>"><?= h($linkText) ?> →</a>
                    </li>
                <?php endforeach; ?>
            </ol>
        </details>
        <?php
        return;
    }
    ?>
    <section class="role-workflow panel" aria-labelledby="role-workflow-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">HOW MEALDASH WORKS</p>
                <h2 id="role-workflow-title"><?= h($workflow["title"]) ?></h2>
                <p class="muted"><?= h($workflow["summary"]) ?></p>
            </div>
        </div>
        <ol class="role-workflow__steps">
            <?php foreach ($workflow["steps"] as $index => [$title, $description, $href, $linkText]): ?>
                <li>
                    <span class="badge">Step <?= $index + 1 ?></span>
                    <h3><?= h($title) ?></h3>
                    <p><?= h($description) ?></p>
                    <a href="<?= h($href) ?>"><?= h($linkText) ?> →</a>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
    <?php
}
