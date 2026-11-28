<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

$productSlug = trim($_GET["product"] ?? $_POST["product"] ?? "");
$productName = $products[$productSlug] ?? "";
$error = "";
$successReference = null;

$customerName = "";
$email = "";
$contactNumber = "";
$quantity = "1";
$notes = "";

if ($_SERVER["REQUEST_METHOD"] !== "POST" && !empty($_SESSION["email"])) {
    $profileStmt = $conn->prepare("SELECT first_name, last_name, email FROM user_table WHERE email = ?");
    if ($profileStmt) {
        $profileStmt->bind_param("s", $_SESSION["email"]);
        $profileStmt->execute();
        $profile = $profileStmt->get_result()->fetch_assoc();
        $profileStmt->close();

        if ($profile) {
            $customerName = trim($profile["first_name"] . " " . $profile["last_name"]);
            $email = $profile["email"];
        }
    }
}

if (empty($_SESSION["order_csrf_token"])) {
    $_SESSION["order_csrf_token"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["order_csrf_token"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customerName = trim($_POST["customer_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $contactNumber = trim($_POST["contact_number"] ?? "");
    $quantity = trim($_POST["quantity"] ?? "");
    $notes = trim($_POST["notes"] ?? "");

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrfToken, $_POST["csrf_token"])
    ) {
        $error = "This form expired. Please refresh the page and try again.";
    } elseif ($productName === "") {
        $error = "Please choose an item from the catalogue.";
    } elseif ($customerName === "" || strlen($customerName) > 100) {
        $error = "Please enter your name (maximum 100 characters).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50) {
        $error = "Please enter a valid email address (maximum 50 characters).";
    } elseif (
        !preg_match("/^[0-9+(). -]{7,25}$/", $contactNumber) ||
        !preg_match("/\d/", $contactNumber)
    ) {
        $error = "Please enter a valid contact number.";
    } elseif (
        filter_var($quantity, FILTER_VALIDATE_INT) === false ||
        (int) $quantity < 1 ||
        (int) $quantity > 99
    ) {
        $error = "Please choose a quantity between 1 and 99.";
    } elseif (strlen($notes) > 500) {
        $error = "Notes must not exceed 500 characters.";
    } else {
        $quantityValue = (int) $quantity;
        $notesValue = ($notes === "") ? null : $notes;
        $status = "pending";
        $accountEmail = (
            ($_SESSION["logged_in"] ?? false) === true &&
            ($_SESSION["type"] ?? "") === "user"
        ) ? ($_SESSION["email"] ?? null) : null;

        try {
            $stmt = $conn->prepare("INSERT INTO order_request_table
                (product_slug, product_name, quantity, customer_name, email, account_email,
                 contact_number, notes, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

            if (!$stmt) {
                throw new RuntimeException("Unable to prepare the order enquiry.");
            }

            $stmt->bind_param(
                "ssissssss",
                $productSlug,
                $productName,
                $quantityValue,
                $customerName,
                $email,
                $accountEmail,
                $contactNumber,
                $notesValue,
                $status
            );

            if (!$stmt->execute()) {
                throw new RuntimeException("Unable to save the order enquiry.");
            }

            $reference = $stmt->insert_id;
            $stmt->close();

            $_SESSION["order_request_success"] = (int) $reference;
            header("Location: order.php?product=" . urlencode($productSlug) . "&sent=1");
            exit;
        } catch (Throwable $e) {
            if (isset($stmt) && $stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
            $error = "We couldn't save your enquiry. Please try again.";
        }
    }
}

if (
    ($_GET["sent"] ?? "") === "1" &&
    isset($_SESSION["order_request_success"])
) {
    $successReference = (int) $_SESSION["order_request_success"];
    unset($_SESSION["order_request_success"]);
}

function orderEscape($value)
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
    <title>Order Enquiry | Kuching Bites</title>
</head>
<body>
    <header class="navbar">
        <h1 class="logo">Kuching Bites</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="main_menu.php">Explore</a>
            <a href="profile.php">Profile</a>
            <?php if (($_SESSION["logged_in"] ?? false) === true): ?>
                <span class="nav-user">Logged in</span>
                <?php if (($_SESSION["type"] ?? "") === "user"): ?>
                    <a href="order_history.php">Order History</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="registration.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <section class="registration-page">
            <div class="registration-card">
                <p class="section-label">KUCHING BITES</p>
                <h2>Order Enquiry</h2>
                <p class="registration-intro">
                    Send an enquiry about a catalogue item. This submits a request for follow-up; it is not a payment or a confirmed purchase.
                </p>
                <?php if ($productName === ""): ?>
                    <div class="profile-message error">
                        Please choose an item from the catalogue before starting an order enquiry.
                    </div>
                <?php else: ?>
                    <div class="about-content">
                        <h3><?= orderEscape($productName) ?></h3>
                        <p>Fill in your contact details and we will follow up about availability and fulfilment.</p>
                    </div>
                    <?php if ($successReference !== null): ?>
                        <div class="profile-message success" role="status">
                            Your enquiry for <?= orderEscape($productName) ?> was saved. Reference number: <strong>#<?= $successReference ?></strong>.
                        </div>
                        <?php if (($_SESSION["type"] ?? "") === "user"): ?>
                            <div class="registration-actions">
                                <a href="order_history.php" class="btn btn-primary">View Order History</a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($error !== ""): ?>
                            <div class="profile-message error" role="alert"><?= orderEscape($error) ?></div>
                        <?php endif; ?>

                        <form
                            action="order.php?product=<?= urlencode($productSlug) ?>"
                            method="POST"
                            class="registration-form"
                        >
                            <input type="hidden" name="csrf_token" value="<?= orderEscape($csrfToken) ?>">
                            <input type="hidden" name="product" value="<?= orderEscape($productSlug) ?>">
                            <?php if (($_SESSION["type"] ?? "") === "user"): ?>
                                <p class="profile-message">Requests submitted while signed in will appear in your order history.</p>
                            <?php endif; ?>
                            <div class="form-group">
                                <label for="quantity">Quantity</label>
                                <input type="number" id="quantity" name="quantity" min="1" max="99" value="<?= orderEscape($quantity) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="customer_name">Your Name</label>
                                <input type="text" id="customer_name" name="customer_name" maxlength="100" value="<?= orderEscape($customerName) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" maxlength="50" value="<?= orderEscape($email) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="contact_number">Contact Number</label>
                                <input type="tel" id="contact_number" name="contact_number" maxlength="25" value="<?= orderEscape($contactNumber) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="notes">Notes (optional)</label>
                                <input type="text" id="notes" name="notes" maxlength="500" value="<?= orderEscape($notes) ?>" placeholder="Any details about your enquiry">
                            </div>
                            <div class="registration-actions">
                                <button type="submit" class="btn btn-primary">Send Order Enquiry</button>
                                <a href="catalog.php" class="btn btn-secondary">Back to Catalogue</a>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="registration-actions">
                    <a href="index.php" class="btn btn-secondary">Back to Home</a>
                </div>
            </div>
        </section>
    </main>

    <footer><a href="about.php">About Kuching Bites</a></footer>
</body>
</html>
