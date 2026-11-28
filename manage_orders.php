<?php
require_once "auth.php";
requireLogin("admin");
require_once "db.php";

$products = [
    "sarawak-laksa" => "Sarawak Laksa",
    "kolo-mee" => "Kolo Mee",
    "kueh-chap" => "Kueh Chap",
    "manok-pansuh" => "Manok Pansuh",
    "nasi-aruk" => "Nasi Aruk",
    "mee-kacang" => "Mee Kacang",
    "kek-lapis-sarawak" => "Kek Lapis Sarawak",
    "kompia" => "Kompia",
    "kuih-bangkit" => "Kuih Bangkit",
    "kuih-cincin" => "Kuih Cincin",
    "tebaloi" => "Tebaloi",
    "sarawak-pepper-crackers" => "Sarawak Pepper Crackers",
    "sarawak-white-pepper" => "Sarawak White Pepper",
    "sarawak-black-pepper" => "Sarawak Black Pepper",
    "dabai" => "Dabai",
    "sarawak-honey" => "Sarawak Honey",
    "gula-apong" => "Gula Apong",
    "sarawak-coffee" => "Sarawak Coffee"
];
$validStatuses = ["pending", "contacted", "cancelled"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["csrf_token"];
$error = "";
$formMode = isset($_GET["add"]) ? "add" : "";
$editingId = null;
$formData = [
    "product_slug" => "sarawak-laksa",
    "quantity" => "1",
    "customer_name" => "",
    "email" => "",
    "contact_number" => "",
    "notes" => "",
    "status" => "pending"
];

function orderAdminEscape($value)
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

if (isset($_GET["edit"])) {
    $editingId = filter_var($_GET["edit"], FILTER_VALIDATE_INT);

    if (!$editingId) {
        $error = "Invalid order enquiry.";
    } else {
        $editStmt = $conn->prepare("SELECT product_slug, quantity, customer_name, email,
            contact_number, notes, status FROM order_request_table WHERE id = ?");

        if ($editStmt) {
            $editStmt->bind_param("i", $editingId);
            $editStmt->execute();
            $existing = $editStmt->get_result()->fetch_assoc();
            $editStmt->close();

            if ($existing) {
                $formMode = "edit";
                $formData = array_merge($formData, $existing);
            } else {
                $editingId = null;
                $error = "Order enquiry could not be found.";
            }
        } else {
            $editingId = null;
            $error = "Unable to load this order enquiry.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postedToken = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";
    $requestId = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);

    if (!hash_equals($csrfToken, $postedToken)) {
        $error = "Invalid request token. Please refresh and try again.";
    } elseif ($action === "delete") {
        if (!$requestId) {
            $error = "Invalid order enquiry.";
        } else {
            $stmt = $conn->prepare("DELETE FROM order_request_table WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $requestId);
                if ($stmt->execute() && $stmt->affected_rows === 1) {
                    $stmt->close();
                    header("Location: manage_orders.php?success=deleted");
                    exit;
                }
                $stmt->close();
            }
            $error = "Order enquiry could not be deleted.";
        }
    } elseif ($action === "status") {
        $newStatus = $_POST["status"] ?? "";
        if (!$requestId || !in_array($newStatus, ["contacted", "cancelled"], true)) {
            $error = "Invalid order enquiry update.";
        } else {
            $stmt = $conn->prepare("UPDATE order_request_table SET status = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("si", $newStatus, $requestId);
                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: manage_orders.php?success=status");
                    exit;
                }
                $stmt->close();
            }
            $error = "Unable to update this order enquiry.";
        }
    } elseif ($action === "add" || $action === "edit") {
        $formMode = $action;
        $editingId = ($action === "edit") ? $requestId : null;
        $formData = [
            "product_slug" => trim($_POST["product_slug"] ?? ""),
            "quantity" => trim($_POST["quantity"] ?? ""),
            "customer_name" => trim($_POST["customer_name"] ?? ""),
            "email" => trim($_POST["email"] ?? ""),
            "contact_number" => trim($_POST["contact_number"] ?? ""),
            "notes" => trim($_POST["notes"] ?? ""),
            "status" => $_POST["status"] ?? "pending"
        ];

        $quantity = filter_var($formData["quantity"], FILTER_VALIDATE_INT);
        $contactNumber = $formData["contact_number"];

        if ($action === "edit" && !$editingId) {
            $error = "Invalid order enquiry.";
        } elseif (!isset($products[$formData["product_slug"]])) {
            $error = "Please select a valid catalogue item.";
        } elseif ($quantity === false || $quantity < 1 || $quantity > 99) {
            $error = "Quantity must be between 1 and 99.";
        } elseif ($formData["customer_name"] === "" || strlen($formData["customer_name"]) > 100) {
            $error = "Please enter a customer name (maximum 100 characters).";
        } elseif (!filter_var($formData["email"], FILTER_VALIDATE_EMAIL) || strlen($formData["email"]) > 50) {
            $error = "Please enter a valid email address (maximum 50 characters).";
        } elseif (
            !preg_match("/^[0-9+(). -]{7,25}$/", $contactNumber) ||
            !preg_match("/\d/", $contactNumber)
        ) {
            $error = "Please enter a valid contact number.";
        } elseif (strlen($formData["notes"]) > 500) {
            $error = "Notes must not exceed 500 characters.";
        } elseif (!in_array($formData["status"], $validStatuses, true)) {
            $error = "Please select a valid status.";
        } else {
            $productSlug = $formData["product_slug"];
            $productName = $products[$productSlug];
            $quantity = (int) $quantity;
            $customerName = $formData["customer_name"];
            $email = $formData["email"];
            $notes = ($formData["notes"] === "") ? null : $formData["notes"];
            $status = $formData["status"];

            if ($action === "add") {
                $stmt = $conn->prepare("INSERT INTO order_request_table
                    (product_slug, product_name, quantity, customer_name, email, contact_number, notes, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

                if ($stmt) {
                    $stmt->bind_param("ssisssss", $productSlug, $productName, $quantity,
                        $customerName, $email, $contactNumber, $notes, $status);
                }
            } else {
                $stmt = $conn->prepare("UPDATE order_request_table
                    SET product_slug = ?, product_name = ?, quantity = ?, customer_name = ?,
                        email = ?, contact_number = ?, notes = ?, status = ?
                    WHERE id = ?");

                if ($stmt) {
                    $stmt->bind_param("ssisssssi", $productSlug, $productName, $quantity,
                        $customerName, $email, $contactNumber, $notes, $status, $editingId);
                }
            }

            if (isset($stmt) && $stmt && $stmt->execute()) {
                $stmt->close();
                header("Location: manage_orders.php?success=" . $action . "ed");
                exit;
            }

            if (isset($stmt) && $stmt) {
                $stmt->close();
            }
            $error = "Unable to save this order enquiry.";
        }
    } else {
        $error = "Invalid request.";
    }
}

$successMessages = [
    "added" => "Order enquiry added successfully.",
    "edited" => "Order enquiry updated successfully.",
    "deleted" => "Order enquiry deleted successfully.",
    "status" => "Order enquiry status updated."
];
$success = $successMessages[$_GET["success"] ?? ""] ?? "";

$result = $conn->query("SELECT id, product_name, quantity, customer_name, email,
    contact_number, notes, status, created_at
    FROM order_request_table
    ORDER BY created_at DESC, id DESC");
if (!$result) {
    die("Unable to retrieve order enquiries.");
}

$statsResult = $conn->query("SELECT COUNT(*) AS total,
    SUM(status = 'pending') AS pending,
    SUM(status = 'contacted') AS contacted,
    SUM(status = 'cancelled') AS cancelled
    FROM order_request_table");
$stats = $statsResult ? $statsResult->fetch_assoc() : [
    "total" => 0,
    "pending" => 0,
    "contacted" => 0,
    "cancelled" => 0
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css?v=18">
    <title>Manage Order Enquiries - Kuching Bites</title>
</head>
<body>
    <header class="navbar admin-navbar">
        <h1 class="logo">Kuching Bites</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="main_menu_admin.php">Admin Dashboard</a>
            <span class="nav-user">Admin Logged In</span>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main class="manage-accounts-page manage-activities-page">
        <section class="manage-accounts-header">
            <div>
                <p class="section-label">ADMINISTRATION PANEL</p>
                <h2>Manage Order Enquiries</h2>
                <p>Review catalogue requests and record when you have followed up.</p>
            </div>
            <?php if ($formMode === ""): ?>
                <a href="manage_orders.php?add=1#order-form" class="btn btn-primary">+ Add Order Enquiry</a>
            <?php endif; ?>
        </section>

        <?php if ($success !== ""): ?>
            <div class="community-message success" role="status"><?= orderAdminEscape($success) ?></div>
        <?php endif; ?>
        <?php if ($error !== ""): ?>
            <div class="community-message error" role="alert"><?= orderAdminEscape($error) ?></div>
        <?php endif; ?>
        <?php if ($formMode !== ""): ?>
            <section class="add-user-card" id="order-form">
                <div class="add-user-heading">
                    <h3><?= $formMode === "edit" ? "Edit Order Enquiry" : "Add Order Enquiry" ?></h3>
                    <p>Enter the catalogue item and customer contact details.</p>
                </div>
                <form method="POST" action="manage_orders.php" class="registration-form">
                    <input type="hidden" name="csrf_token" value="<?= orderAdminEscape($csrfToken) ?>">
                    <input type="hidden" name="action" value="<?= orderAdminEscape($formMode) ?>">
                    <?php if ($formMode === "edit"): ?>
                        <input type="hidden" name="id" value="<?= (int) $editingId ?>">
                    <?php endif; ?>
                    <div class="add-user-form-grid">
                        <div class="form-group">
                            <label for="product_slug">Catalogue Item</label>
                            <select id="product_slug" name="product_slug" required>
                                <?php foreach ($products as $slug => $name): ?>
                                    <option value="<?= orderAdminEscape($slug) ?>" <?= $formData["product_slug"] === $slug ? "selected" : "" ?>><?= orderAdminEscape($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="quantity">Quantity</label>
                            <input type="number" id="quantity" name="quantity" min="1" max="99" value="<?= orderAdminEscape($formData["quantity"]) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="customer_name">Customer Name</label>
                            <input type="text" id="customer_name" name="customer_name" maxlength="100" value="<?= orderAdminEscape($formData["customer_name"]) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" maxlength="50" value="<?= orderAdminEscape($formData["email"]) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="contact_number">Contact Number</label>
                            <input type="tel" id="contact_number" name="contact_number" maxlength="25" value="<?= orderAdminEscape($formData["contact_number"]) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" required>
                                <?php foreach ($validStatuses as $statusOption): ?>
                                    <option value="<?= orderAdminEscape($statusOption) ?>" <?= $formData["status"] === $statusOption ? "selected" : "" ?>><?= ucfirst(orderAdminEscape($statusOption)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <input type="text" id="notes" name="notes" maxlength="500" value="<?= orderAdminEscape($formData["notes"]) ?>">
                        </div>
                    </div>
                    <div class="add-user-actions">
                        <button type="submit" class="btn btn-primary"><?= $formMode === "edit" ? "Save Changes" : "Create Enquiry" ?></button>
                        <a href="manage_orders.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <section class="account-statistics activity-statistics">
            <?php foreach (["total" => "Total Enquiries", "pending" => "Pending", "contacted" => "Contacted", "cancelled" => "Cancelled"] as $key => $label): ?>
                <div class="account-stat-card"><p><?= orderAdminEscape($label) ?></p><h3><?= (int) ($stats[$key] ?? 0) ?></h3></div>
            <?php endforeach; ?>
        </section>

        <section class="account-table-card">
            <div class="account-table-header">
                <div>
                    <h3>Catalogue Enquiries</h3>
                    <p>Requests are for follow-up and are not paid or confirmed purchases.</p>
                </div>
            </div>
            <div class="account-table-wrapper">
                <table class="account-table activity-registration-table">
                    <thead>
                        <tr>
                            <th>Item</th><th>Qty</th><th>Customer</th><th>Email</th>
                            <th>Contact</th><th>Notes</th><th>Submitted</th><th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($request = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= orderAdminEscape($request["product_name"]) ?></td>
                                    <td><?= (int) $request["quantity"] ?></td>
                                    <td><?= orderAdminEscape($request["customer_name"]) ?></td>
                                    <td><?= orderAdminEscape($request["email"]) ?></td>
                                    <td><?= orderAdminEscape($request["contact_number"]) ?></td>
                                    <td><?= orderAdminEscape($request["notes"] ?: "—") ?></td>
                                    <td><?= orderAdminEscape($request["created_at"]) ?></td>
                                    <td><span class="community-status status-<?= orderAdminEscape($request["status"]) ?>"><?= ucfirst(orderAdminEscape($request["status"])) ?></span></td>
                                    <td>
                                        <div class="community-action-buttons">
                                            <a class="community-edit-btn" href="manage_orders.php?edit=<?= (int) $request["id"] ?>#order-form">Edit</a>
                                            <form method="POST" action="manage_orders.php" onsubmit="return confirm('Delete this order enquiry? This cannot be undone.');">
                                                <input type="hidden" name="csrf_token" value="<?= orderAdminEscape($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $request["id"] ?>">
                                                <button type="submit" class="community-delete-btn">Delete</button>
                                            </form>
                                            <?php if ($request["status"] === "pending"): ?>
                                                <?php foreach (["contacted" => "Mark Contacted", "cancelled" => "Cancel"] as $statusValue => $label): ?>
                                                    <form method="POST" action="manage_orders.php">
                                                        <input type="hidden" name="csrf_token" value="<?= orderAdminEscape($csrfToken) ?>">
                                                        <input type="hidden" name="action" value="status">
                                                        <input type="hidden" name="id" value="<?= (int) $request["id"] ?>">
                                                        <input type="hidden" name="status" value="<?= orderAdminEscape($statusValue) ?>">
                                                        <button type="submit" class="<?= $statusValue === "contacted" ? "community-approve-btn" : "community-reject-btn" ?>"><?= orderAdminEscape($label) ?></button>
                                                    </form>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="9" class="account-empty">No order enquiries yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="account-table-footer">
                Showing <strong><?= (int) $result->num_rows ?></strong> enquiry/enquiries
            </div>
        </section>

        <div class="account-back">
            <a href="main_menu_admin.php" class="btn btn-secondary">&larr; Back to Admin Dashboard</a>
        </div>
    </main>

    <footer><a href="about.php">About Kuching Bites</a></footer>
</body>
</html>
