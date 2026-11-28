<?php
require_once "auth.php";
requireLogin("user");
require_once "db.php";

$accountEmail = $_SESSION["email"];

$statsStmt = $conn->prepare("SELECT COUNT(*) AS total,
    SUM(status = 'pending') AS pending,
    SUM(status = 'contacted') AS contacted,
    SUM(status = 'cancelled') AS cancelled
    FROM order_request_table
    WHERE account_email = ?");

if (!$statsStmt) {
    die("Unable to retrieve your order history.");
}

$statsStmt->bind_param("s", $accountEmail);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

$historyStmt = $conn->prepare("SELECT id, product_name, quantity, status, created_at
    FROM order_request_table
    WHERE account_email = ?
    ORDER BY created_at DESC, id DESC");

if (!$historyStmt) {
    die("Unable to retrieve your order history.");
}

$historyStmt->bind_param("s", $accountEmail);
$historyStmt->execute();
$requests = $historyStmt->get_result();

function orderHistoryEscape($value)
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css?v=18">
    <title>Order History - Kuching Bites</title>
</head>
<body>
    <header class="navbar">
        <h1 class="logo">Kuching Bites</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="main_menu.php">Explore</a>
            <a href="profile.php">Profile</a>
            <a href="order_history.php">Order History</a>
            <span class="nav-user">Logged in</span>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main class="manage-accounts-page manage-activities-page">
        <section class="manage-accounts-header">
            <div>
                <p class="section-label">YOUR ACCOUNT</p>
                <h2>Order Enquiry History</h2>
                <p>View catalogue enquiries you submitted while signed in.</p>
            </div>
            <a href="catalog.php" class="btn btn-primary">Browse Catalogue</a>
        </section>

        <section class="account-statistics activity-statistics">
            <?php foreach (["total" => "Total Enquiries", "pending" => "Pending", "contacted" => "Contacted", "cancelled" => "Cancelled"] as $key => $label): ?>
                <div class="account-stat-card"><p><?= orderHistoryEscape($label) ?></p><h3><?= (int) ($stats[$key] ?? 0) ?></h3></div>
            <?php endforeach; ?>
        </section>

        <section class="account-table-card">
            <div class="account-table-header">
                <div>
                    <h3>Your Catalogue Enquiries</h3>
                    <p>These are follow-up requests, not paid or confirmed purchases.</p>
                </div>
            </div>
            <div class="account-table-wrapper">
                <table class="account-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Submitted</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($requests->num_rows > 0): ?>
                            <?php while ($request = $requests->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= (int) $request["id"] ?></td>
                                    <td><?= orderHistoryEscape($request["product_name"]) ?></td>
                                    <td><?= (int) $request["quantity"] ?></td>
                                    <td><?= orderHistoryEscape($request["created_at"]) ?></td>
                                    <td><span class="community-status status-<?= orderHistoryEscape($request["status"]) ?>"><?= ucfirst(orderHistoryEscape($request["status"])) ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="account-empty">You have no order enquiries yet. Use the catalogue to send one.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="account-table-footer">
                Showing <strong><?= (int) $requests->num_rows ?></strong> enquiry/enquiries
            </div>
        </section>

        <div class="account-back">
            <a href="main_menu.php" class="btn btn-secondary">&larr; Back to Explore</a>
        </div>
    </main>

    <footer><a href="about.php">About Kuching Bites</a></footer>
</body>
</html>
<?php
$historyStmt->close();
?>
