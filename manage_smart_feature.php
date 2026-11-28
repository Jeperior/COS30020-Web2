<?php

// =========================================
// MANAGE SMART FEATURE
// Admin page to review, approve, reject, edit,
// or add smart feature entries in smart_feature_table.
// Consistent layout with other manage pages.
// =========================================

require_once "auth.php";
requireLogin("admin");

require_once "db.php";

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["csrf_token"];

$error   = "";
$success = "";

// -------------------------
// Helper functions
// -------------------------

function sfClean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function uploadSmartFeatureImage($file) {
    if (!isset($file) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("Image upload failed. Please try again.");
    }

    if ($file["size"] > 5 * 1024 * 1024) {
        throw new Exception("Item image must not exceed 5MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file["tmp_name"]);

    $allowed = [
        "image/jpeg" => "jpg",
        "image/png"  => "png"
    ];

    if (!isset($allowed[$mime])) {
        throw new Exception("Only JPG, JPEG and PNG images are allowed.");
    }

    $dir = __DIR__ . "/smart_feature_images/";
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filename    = bin2hex(random_bytes(16)) . "." . $allowed[$mime];
    $relPath     = "smart_feature_images/" . $filename;
    $destination = __DIR__ . "/" . $relPath;

    if (!move_uploaded_file($file["tmp_name"], $destination)) {
        throw new Exception("Unable to save uploaded image.");
    }

    return $relPath;
}

function uploadSmartFeaturePdf($file) {
    if (!isset($file) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("PDF upload failed. Please try again.");
    }

    if ($file["size"] > 7 * 1024 * 1024) {
        throw new Exception("PDF description must not exceed 7MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file["tmp_name"]);

    if ($mime !== "application/pdf") {
        throw new Exception("Only PDF files are allowed for the description.");
    }

    $dir = __DIR__ . "/smart_feature_description/";
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $filename    = bin2hex(random_bytes(16)) . ".pdf";
    $relPath     = "smart_feature_description/" . $filename;
    $destination = __DIR__ . "/" . $relPath;

    if (!move_uploaded_file($file["tmp_name"], $destination)) {
        throw new Exception("Unable to save uploaded PDF description.");
    }

    return $relPath;
}

function deleteSmartFeatureFile($relPath) {
    if (empty($relPath)) {
        return;
    }
    $fullPath = __DIR__ . "/" . $relPath;
    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

// -------------------------
// POST handling
// -------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrfToken, $_POST["csrf_token"])
    ) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $action = $_POST["action"] ?? "";
        $id     = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);

        // --- Approve / Reject / Delete ---
        if (in_array($action, ["approve", "reject", "delete"], true) && $id) {

            if ($action === "delete") {
                $fetch = $conn->prepare(
                    "SELECT item_image, description_file FROM smart_feature_table WHERE id = ?"
                );
                $fetch->bind_param("i", $id);
                $fetch->execute();
                $existing = $fetch->get_result()->fetch_assoc();
                $fetch->close();

                $stmt = $conn->prepare("DELETE FROM smart_feature_table WHERE id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    if (!empty($existing["item_image"])) {
                        deleteSmartFeatureFile($existing["item_image"]);
                    }
                    if (!empty($existing["description_file"])) {
                        deleteSmartFeatureFile($existing["description_file"]);
                    }
                    $stmt->close();
                    header("Location: manage_smart_feature.php?success=deleted");
                    exit;
                }
                $error = "Unable to delete this entry.";
                $stmt->close();

            } else {
                $newStatus = ($action === "approve") ? "approved" : "rejected";
                $stmt      = $conn->prepare(
                    "UPDATE smart_feature_table SET status = ? WHERE id = ?"
                );
                $stmt->bind_param("si", $newStatus, $id);

                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: manage_smart_feature.php?success=" . $newStatus);
                    exit;
                }
                $error = "Unable to update status.";
                $stmt->close();
            }

        // --- Add / Edit ---
        } elseif ($action === "add" || $action === "edit") {

            $itemName     = trim($_POST["item_name"] ?? "");
            $itemCategory = trim($_POST["item_category"] ?? "");
            $validCats    = ["Food", "Beverage", "Dessert", "Other"];

            if ($itemName === "" || strlen($itemName) > 50) {
                $error = "Please enter an item name (maximum 50 characters).";
            } elseif (!in_array($itemCategory, $validCats, true)) {
                $error = "Please select a valid item category.";
            } else {
                try {
                    if ($action === "add") {
                        if (!isset($_FILES["description_file"]) || $_FILES["description_file"]["error"] === UPLOAD_ERR_NO_FILE) {
                            throw new Exception("Please upload a PDF description.");
                        }

                        $imagePath = uploadSmartFeatureImage($_FILES["item_image"] ?? null);
                        $pdfPath   = uploadSmartFeaturePdf($_FILES["description_file"]);
                        $status    = "approved"; // Admin-added entries are directly approved

                        $stmt = $conn->prepare(
                            "INSERT INTO smart_feature_table (item_name, item_category, item_image, description_file, status)
                             VALUES (?, ?, ?, ?, ?)"
                        );
                        $stmt->bind_param("sssss", $itemName, $itemCategory, $imagePath, $pdfPath, $status);

                        if (!$stmt->execute()) {
                            throw new Exception("Failed to save entry to database.");
                        }
                        $stmt->close();

                        header("Location: manage_smart_feature.php?success=added");
                        exit;

                    } elseif ($action === "edit" && $id) {

                        $fetch = $conn->prepare(
                            "SELECT item_image, description_file FROM smart_feature_table WHERE id = ?"
                        );
                        $fetch->bind_param("i", $id);
                        $fetch->execute();
                        $current = $fetch->get_result()->fetch_assoc();
                        $fetch->close();

                        if (!$current) {
                            throw new Exception("Entry not found.");
                        }

                        $imagePath = $current["item_image"];
                        if (isset($_FILES["item_image"]) && $_FILES["item_image"]["error"] !== UPLOAD_ERR_NO_FILE) {
                            $newImage = uploadSmartFeatureImage($_FILES["item_image"]);
                            if ($newImage) {
                                if (!empty($current["item_image"])) {
                                    deleteSmartFeatureFile($current["item_image"]);
                                }
                                $imagePath = $newImage;
                            }
                        }

                        $pdfPath = $current["description_file"];
                        if (isset($_FILES["description_file"]) && $_FILES["description_file"]["error"] !== UPLOAD_ERR_NO_FILE) {
                            $newPdf = uploadSmartFeaturePdf($_FILES["description_file"]);
                            if ($newPdf) {
                                if (!empty($current["description_file"])) {
                                    deleteSmartFeatureFile($current["description_file"]);
                                }
                                $pdfPath = $newPdf;
                            }
                        }

                        $stmt = $conn->prepare(
                            "UPDATE smart_feature_table
                             SET item_name = ?, item_category = ?, item_image = ?, description_file = ?
                             WHERE id = ?"
                        );
                        $stmt->bind_param("ssssi", $itemName, $itemCategory, $imagePath, $pdfPath, $id);

                        if (!$stmt->execute()) {
                            throw new Exception("Failed to update entry.");
                        }
                        $stmt->close();

                        header("Location: manage_smart_feature.php?success=updated");
                        exit;
                    }
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
            }

        } else {
            $error = "Invalid request action.";
        }
    }
}

// -------------------------
// Flash messages
// -------------------------

$flashMap = [
    "added"    => "Smart feature entry added successfully.",
    "updated"  => "Smart feature entry updated successfully.",
    "approved" => "Entry approved successfully.",
    "rejected" => "Entry rejected successfully.",
    "deleted"  => "Entry deleted successfully.",
];
$success = $flashMap[$_GET["success"] ?? ""] ?? "";

// -------------------------
// Edit entry loading
// -------------------------

$editEntry = null;
if (isset($_GET["edit"])) {
    $editId = filter_var($_GET["edit"], FILTER_VALIDATE_INT);
    if ($editId) {
        $stmt = $conn->prepare("SELECT * FROM smart_feature_table WHERE id = ?");
        $stmt->bind_param("i", $editId);
        $stmt->execute();
        $editEntry = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// -------------------------
// Search & filter
// -------------------------

$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $term = "%" . $search . "%";
    $stmt = $conn->prepare(
        "SELECT *
         FROM smart_feature_table
         WHERE item_name     LIKE ?
            OR item_category LIKE ?
            OR status        LIKE ?
         ORDER BY id DESC"
    );
    $stmt->bind_param("sss", $term, $term, $term);
    $stmt->execute();
    $entries = $stmt->get_result();
    $stmt->close();
} else {
    $entries = $conn->query("SELECT * FROM smart_feature_table ORDER BY id DESC");
}

// -------------------------
// Statistics
// -------------------------

$statsRes = $conn->query(
    "SELECT
        COUNT(*)                    AS total,
        SUM(status = 'pending')     AS pending,
        SUM(status = 'approved')    AS approved,
        SUM(status = 'rejected')    AS rejected
     FROM smart_feature_table"
);
$stats = $statsRes->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="style/style.css?v=8">

    <title>Manage Smart Feature | Kuching Bites</title>

</head>

<body>

    <!-- =========================
         NAVIGATION BAR
         ========================= -->

    <header class="navbar admin-navbar">

        <h1 class="logo">Kuching Bites</h1>

        <nav>
            <a href="index.php">Home</a>
            <a href="main_menu_admin.php">Admin Dashboard</a>
            <span class="nav-user">Admin Logged In</span>
            <a href="logout.php">Logout</a>
        </nav>

    </header>

    <!-- =========================
         MAIN CONTENT
         ========================= -->

    <main class="manage-community-page">

        <!-- PAGE HEADER -->
        <section class="community-page-header">
            <div>
                <span class="section-label">ADMINISTRATION PANEL</span>
                <h1>Manage Smart Feature</h1>
                <p>View, approve, reject, edit, or add smart feature entries.</p>
            </div>

            <?php if (!$editEntry): ?>
                <button
                    type="button"
                    class="btn btn-primary community-add-btn"
                    id="addEntryBtn"
                    onclick="toggleEntryForm()"
                >
                    + Add New Item
                </button>
            <?php endif; ?>
        </section>

        <!-- ALERTS -->
        <?php if ($success !== ""): ?>
            <div class="community-message success">
                <?= sfClean($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="community-message error">
                <?= sfClean($error) ?>
            </div>
        <?php endif; ?>

        <!-- =========================
             ADD / EDIT ENTRY FORM
             ========================= -->

        <section
            class="community-form-card"
            id="entryForm"
            style="<?= $editEntry ? 'display:block;' : 'display:none;' ?>"
        >
            <div class="community-form-heading">
                <h2><?= $editEntry ? "Edit Smart Feature Entry" : "Add Smart Feature Entry" ?></h2>
                <p>
                    <?= $editEntry
                        ? "Update the entry information below."
                        : "Add a new verified smart feature item to the website." ?>
                </p>
            </div>

            <form
                method="POST"
                action="manage_smart_feature.php"
                enctype="multipart/form-data"
            >
                <input type="hidden" name="csrf_token" value="<?= sfClean($csrfToken) ?>">
                <input type="hidden" name="action" value="<?= $editEntry ? 'edit' : 'add' ?>">

                <?php if ($editEntry): ?>
                    <input type="hidden" name="id" value="<?= (int)$editEntry["id"] ?>">
                <?php endif; ?>

                <div class="community-form-grid">
                    <div class="community-form-group">
                        <label for="item_name">Item Name</label>
                        <input
                            type="text"
                            id="item_name"
                            name="item_name"
                            maxlength="50"
                            required
                            placeholder="e.g. Sarawak Laksa"
                            value="<?= sfClean($editEntry["item_name"] ?? "") ?>"
                        >
                    </div>

                    <div class="community-form-group">
                        <label for="item_category">Item Category</label>
                        <select id="item_category" name="item_category" required>
                            <option value="">Select a category</option>
                            <?php foreach (["Food", "Beverage", "Dessert", "Other"] as $cat): ?>
                                <option
                                    value="<?= sfClean($cat) ?>"
                                    <?= ($editEntry["item_category"] ?? "") === $cat ? "selected" : "" ?>
                                >
                                    <?= sfClean($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="community-form-group">
                        <label for="item_image">Item Image (JPG / PNG)</label>
                        <input
                            type="file"
                            id="item_image"
                            name="item_image"
                            accept=".jpg,.jpeg,.png"
                        >
                        <small>Optional. Maximum file size: 5MB.</small>
                    </div>

                    <div class="community-form-group">
                        <label for="description_file">Description File (PDF)</label>
                        <input
                            type="file"
                            id="description_file"
                            name="description_file"
                            accept=".pdf"
                            <?= $editEntry ? "" : "required" ?>
                        >
                        <small><?= $editEntry ? "Leave empty to keep current PDF. " : "" ?>Maximum file size: 7MB.</small>
                    </div>
                </div>

                <?php if ($editEntry && !empty($editEntry["item_image"])): ?>
                    <div class="community-current-image">
                        <label>Current Image</label>
                        <img
                            src="<?= sfClean($editEntry["item_image"]) ?>"
                            alt="Current item image"
                        >
                    </div>
                <?php endif; ?>

                <div class="community-form-actions">
                    <button
                        type="button"
                        class="community-cancel-btn"
                        onclick="cancelEntryForm()"
                    >
                        Cancel
                    </button>

                    <button type="submit" class="community-submit-btn">
                        <?= $editEntry ? "Update Entry" : "Save Entry" ?>
                    </button>
                </div>
            </form>
        </section>

        <!-- =========================
             STATISTICS
             ========================= -->

        <section class="community-statistics">
            <div class="community-stat-card">
                <h3>Total Submissions</h3>
                <p><?= (int)($stats["total"] ?? 0) ?></p>
            </div>

            <div class="community-stat-card">
                <h3>Pending</h3>
                <p><?= (int)($stats["pending"] ?? 0) ?></p>
            </div>

            <div class="community-stat-card">
                <h3>Approved</h3>
                <p><?= (int)($stats["approved"] ?? 0) ?></p>
            </div>

            <div class="community-stat-card">
                <h3>Rejected</h3>
                <p><?= (int)($stats["rejected"] ?? 0) ?></p>
            </div>
        </section>

        <!-- =========================
             ENTRIES TABLE CARD
             ========================= -->

        <section class="community-table-card">
            <div class="community-table-header">
                <div>
                    <h2>Smart Feature Submissions</h2>
                    <p>Approve or reject pending entries, edit details, or delete records.</p>
                </div>

                <form method="GET" action="manage_smart_feature.php" class="community-search">
                    <input
                        type="text"
                        name="search"
                        placeholder="Search by name, category or status..."
                        value="<?= sfClean($search) ?>"
                    >

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== ""): ?>
                        <a href="manage_smart_feature.php">
                            Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="community-table-wrapper">
                <table class="community-table smart-feature-admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Image</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($entries->num_rows > 0): ?>
                            <?php while ($row = $entries->fetch_assoc()): ?>
                                <tr>
                                    <td><?= (int)$row["id"] ?></td>

                                    <td><strong><?= sfClean($row["item_name"]) ?></strong></td>

                                    <td><?= sfClean($row["item_category"]) ?></td>

                                    <td>
                                        <?php if (!empty($row["item_image"]) && file_exists(__DIR__ . "/" . $row["item_image"])): ?>
                                            <button
                                                type="button"
                                                class="community-view-image"
                                                data-image="<?= sfClean($row["item_image"]) ?>"
                                                onclick="openImagePopup(this)"
                                            >
                                                View Image
                                            </button>
                                        <?php else: ?>
                                            <span class="community-no-image">No image</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($row["description_file"]) && file_exists(__DIR__ . "/" . $row["description_file"])): ?>
                                            <a
                                                href="<?= sfClean($row["description_file"]) ?>"
                                                target="_blank"
                                                class="community-view-image"
                                                style="text-decoration:none;"
                                            >
                                                View PDF &rarr;
                                            </a>
                                        <?php else: ?>
                                            <span class="community-no-image">No file</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <span class="community-status status-<?= sfClean($row["status"]) ?>">
                                            <?= ucfirst(sfClean($row["status"])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="community-action-buttons">
                                            <a
                                                href="manage_smart_feature.php?edit=<?= (int)$row["id"] ?>"
                                                class="community-edit-btn"
                                            >
                                                Edit
                                            </a>

                                            <form method="POST">
                                                <input type="hidden" name="csrf_token" value="<?= sfClean($csrfToken) ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="id" value="<?= (int)$row["id"] ?>">

                                                <button
                                                    type="submit"
                                                    class="community-approve-btn"
                                                    <?= $row["status"] === "approved" ? "disabled" : "" ?>
                                                >
                                                    Approve
                                                </button>
                                            </form>

                                            <form method="POST">
                                                <input type="hidden" name="csrf_token" value="<?= sfClean($csrfToken) ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="id" value="<?= (int)$row["id"] ?>">

                                                <button
                                                    type="submit"
                                                    class="community-reject-btn"
                                                    <?= $row["status"] === "rejected" ? "disabled" : "" ?>
                                                >
                                                    Reject
                                                </button>
                                            </form>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this entry and its files?');"
                                            >
                                                <input type="hidden" name="csrf_token" value="<?= sfClean($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int)$row["id"] ?>">

                                                <button type="submit" class="community-delete-btn">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="community-empty">
                                    No smart feature entries found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- BACK BUTTON -->
        <div class="account-back">
            <a href="main_menu_admin.php" class="btn btn-secondary">
                &larr; Back to Admin Dashboard
            </a>
        </div>

    </main>

    <!-- IMAGE POPUP MODAL -->
    <div id="imagePopup" class="image-popup" onclick="closeImagePopup(event)">
        <div class="image-popup-content">
            <button type="button" class="image-popup-close" onclick="closeImagePopup(event)">
                &times;
            </button>
            <img id="popupImage" src="" alt="Item preview">
        </div>
    </div>

    <!-- JAVASCRIPT -->
    <script>
    function toggleEntryForm() {
        const form = document.getElementById("entryForm");
        const button = document.getElementById("addEntryBtn");

        form.style.display = "block";
        if (button) button.style.display = "none";

        form.scrollIntoView({ behavior: "smooth", block: "start" });
    }

    function cancelEntryForm() {
        window.location.href = "manage_smart_feature.php";
    }

    function openImagePopup(element) {
        const imagePath = element.getAttribute("data-image");

        document.getElementById("popupImage").src = imagePath;
        document.getElementById("imagePopup").style.display = "flex";
        document.body.style.overflow = "hidden";
    }

    function closeImagePopup(event) {
        if (
            event.target.id === "imagePopup" ||
            event.target.classList.contains("image-popup-close")
        ) {
            document.getElementById("imagePopup").style.display = "none";
            document.getElementById("popupImage").src = "";
            document.body.style.overflow = "";
        }
    }

    document.addEventListener("keydown", function(event) {
        if (event.key === "Escape") {
            const popup = document.getElementById("imagePopup");
            if (popup) {
                popup.style.display = "none";
                document.getElementById("popupImage").src = "";
                document.body.style.overflow = "";
            }
        }
    });
    </script>

    <footer>
        <a href="about.php">About Kuching Bites</a>
    </footer>

</body>
</html>
