<?php
require_once "auth.php";
requireLogin("user");

require_once "db.php";

$error = "";
$relatedActivity = "";
$success = false;

if (empty($_SESSION["community_submit_csrf_token"])) {
    $_SESSION["community_submit_csrf_token"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["community_submit_csrf_token"];

$contributor = null;
$profileStmt = $conn->prepare("SELECT first_name, last_name FROM user_table WHERE email = ?");
if ($profileStmt) {
    $profileStmt->bind_param("s", $_SESSION["email"]);
    $profileStmt->execute();
    $contributor = $profileStmt->get_result()->fetch_assoc();
    $profileStmt->close();
}

if (!$contributor) {
    $error = "We couldn't find your user profile. Please sign in again.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $error === "") {
    $relatedActivity = trim($_POST["related_activity"] ?? "");

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($csrfToken, $_POST["csrf_token"])
    ) {
        $error = "This form expired. Please refresh the page and try again.";
    } elseif ($relatedActivity === "" || strlen($relatedActivity) > 50) {
        $error = "Please enter the related activity (maximum 50 characters).";
    } elseif (!isset($_FILES["contribution_image"]) || $_FILES["contribution_image"]["error"] === UPLOAD_ERR_NO_FILE) {
        $error = "Please choose a JPG or PNG photo to share.";
    } else {
        $image = $_FILES["contribution_image"];
        $imagePath = "";

        if ($image["error"] !== UPLOAD_ERR_OK) {
            $error = "The image upload failed. Please try again.";
        } elseif ($image["size"] > 5 * 1024 * 1024) {
            $error = "The image must not exceed 5MB.";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($image["tmp_name"]);
            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png"
            ];

            if (!isset($allowedTypes[$mime])) {
                $error = "Only JPG, JPEG and PNG images are allowed.";
            } else {
                $imageDirectory = __DIR__ . DIRECTORY_SEPARATOR . "image";
                if (!is_dir($imageDirectory) && !mkdir($imageDirectory, 0755, true)) {
                    $error = "Unable to prepare the image folder.";
                } else {
                    $fileName = "community_" . bin2hex(random_bytes(12)) . "." . $allowedTypes[$mime];
                    $destination = $imageDirectory . DIRECTORY_SEPARATOR . $fileName;
                    $imagePath = "image/" . $fileName;

                    if (!move_uploaded_file($image["tmp_name"], $destination)) {
                        $error = "Unable to save the uploaded image.";
                        $imagePath = "";
                    }
                }
            }
        }

        if ($error === "") {
            $status = "pending";
            $firstName = $contributor["first_name"];
            $lastName = $contributor["last_name"];
            $stmt = null;

            try {
                $stmt = $conn->prepare("INSERT INTO community_table
                    (first_name, last_name, contribution_image, related_activity, status)
                    VALUES (?, ?, ?, ?, ?)");

                if (!$stmt) {
                    throw new RuntimeException("Unable to prepare the contribution.");
                }

                $stmt->bind_param(
                    "sssss",
                    $firstName,
                    $lastName,
                    $imagePath,
                    $relatedActivity,
                    $status
                );

                if (!$stmt->execute()) {
                    throw new RuntimeException("Unable to save the contribution.");
                }

                $stmt->close();

                $_SESSION["community_submission_success"] = true;
                header("Location: community_add.php?submitted=1");
                exit;
            } catch (Throwable $e) {
                if ($stmt instanceof mysqli_stmt) {
                    $stmt->close();
                }

                if ($imagePath !== "") {
                    $savedImage = __DIR__ . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, $imagePath);
                    if (is_file($savedImage)) {
                        unlink($savedImage);
                    }
                }

                $error = "Unable to submit your contribution. Please try again.";
            }
        }
    }
}

if (($_GET["submitted"] ?? "") === "1" && !empty($_SESSION["community_submission_success"])) {
    $success = true;
    unset($_SESSION["community_submission_success"]);
}

function communitySubmissionEscape($value)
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
    <title>Share a Community Contribution - Kuching Bites</title>
</head>
<body>
    <header class="navbar">
        <h1 class="logo">Kuching Bites</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="main_menu.php">Explore</a>
            <a href="profile.php">Profile</a>
            <span class="nav-user">Logged in</span>
            <a href="logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <section class="registration-page">
            <div class="registration-card">
                <p class="section-label">KUCHING BITES COMMUNITY</p>
                <h2>Share Your Contribution</h2>
                <p class="registration-intro">
                    Share a food experience or local discovery. An administrator will review it before it appears in the public community showcase.
                </p>
                <?php if ($success): ?>
                    <div class="profile-message success" role="status">
                        Your contribution has been sent to the administrator for review. It will appear in the community showcase if approved.
                    </div>
                <?php elseif ($error !== ""): ?>
                    <div class="profile-message error" role="alert"><?= communitySubmissionEscape($error) ?></div>
                <?php endif; ?>
                <?php if (!$success && $contributor): ?>
                    <form method="POST" action="community_add.php" enctype="multipart/form-data" class="registration-form">
                        <input type="hidden" name="csrf_token" value="<?= communitySubmissionEscape($csrfToken) ?>">
                        <div class="form-group">
                            <label>Contributor</label>
                            <input type="text" value="<?= communitySubmissionEscape($contributor["first_name"] . " " . $contributor["last_name"]) ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="related_activity">Related Activity or Experience</label>
                            <input
                                type="text"
                                id="related_activity"
                                name="related_activity"
                                maxlength="50"
                                value="<?= communitySubmissionEscape($relatedActivity) ?>"
                                placeholder="For example, Kuching Food Walk"
                                required
                            >
                        </div>
                        <div class="form-group">
                            <label for="contribution_image">Photo (JPG or PNG, maximum 5MB)</label>
                            <input
                                type="file"
                                id="contribution_image"
                                name="contribution_image"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                required
                            >
                        </div>
                        <div class="registration-actions">
                            <button type="submit" class="btn btn-primary">Submit for Review</button>
                            <a href="community.php" class="btn btn-secondary">Back to Community</a>
                        </div>
                    </form>
                <?php elseif ($success): ?>
                    <div class="registration-actions">
                        <a href="community.php" class="btn btn-primary">Back to Community</a>
                    </div>
                <?php else: ?>
                    <div class="registration-actions">
                        <a href="main_menu.php" class="btn btn-secondary">Back to Explore</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer><a href="about.php">About Kuching Bites</a></footer>
</body>
</html>
