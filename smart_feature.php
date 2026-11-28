<?php

// =========================
// SMART FEATURE PAGE
// Kuching Bites – Food Finder
// Lets users search approved items from smart_feature_table
// by name or category and returns the item with its image
// and a downloadable PDF description.
// =========================

require_once "auth.php";
requireLogin("user");

require_once "db.php";

// -------------------------
// Search state
// -------------------------

$searchName     = trim($_GET["search_name"]    ?? "");
$searchCategory = trim($_GET["search_category"] ?? "");

$searched = ($searchName !== "" || $searchCategory !== "");
$results  = [];
$noMatch  = false;

// -------------------------
// Run query only when the
// user has submitted the form
// -------------------------

if ($searched) {

    // Build a parameterised query that filters by
    // name (partial match) and / or category (exact).
    // Only "approved" entries may appear as results.

    $params     = [];
    $types      = "";
    $conditions = ["status = 'approved'"];

    if ($searchName !== "") {
        $conditions[] = "item_name LIKE ?";
        $params[]     = "%" . $searchName . "%";
        $types       .= "s";
    }

    if (
        $searchCategory !== "" &&
        in_array($searchCategory, ["Food", "Beverage", "Dessert", "Other"], true)
    ) {
        $conditions[] = "item_category = ?";
        $params[]     = $searchCategory;
        $types       .= "s";
    }

    $where = implode(" AND ", $conditions);

    $sql  = "SELECT id, item_name, item_category, item_image, description_file
             FROM smart_feature_table
             WHERE $where
             ORDER BY item_name ASC";

    $stmt = $conn->prepare($sql);

    if ($stmt) {

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $res = $stmt->get_result();

        while ($row = $res->fetch_assoc()) {
            $results[] = $row;
        }

        $stmt->close();
    }

    $noMatch = empty($results);
}

$categories = ["Food", "Beverage", "Dessert", "Other"];

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="style/style.css?v=8">

    <title>Food Finder | Kuching Bites</title>

</head>

<body>

    <!-- =========================
         NAVIGATION BAR
         ========================= -->

    <header class="navbar">

        <h1 class="logo">Kuching Bites</h1>

        <nav>

            <a href="index.php">Home</a>
            <a href="main_menu.php">Explore</a>
            <a href="profile.php">Profile</a>

            <?php if (isset($_SESSION["logged_in"]) && $_SESSION["logged_in"] === true): ?>

                <span class="nav-user">Logged in</span>
                <a href="logout.php">Logout</a>

            <?php else: ?>

                <a href="login.php">Login</a>
                <a href="registration.php">Register</a>

            <?php endif; ?>

        </nav>

    </header>

    <main>

        <!-- =========================
             HERO / INTRO SECTION
             ========================= -->

        <section class="sf-intro">

            <p class="sf-label">KUCHING BITES</p>

            <h2>Food Finder</h2>

            <p class="sf-description">
                Looking for a specific Sarawakian dish, drink or treat?
                Search by name or browse by category to discover
                community-verified food items — complete with photos
                and downloadable descriptions.
            </p>

        </section>

        <!-- =========================
             SEARCH FORM
             ========================= -->

        <section class="sf-search-section">

            <form
                class="sf-search-form"
                method="GET"
                action=""
            >

                <!-- Name field -->
                <div class="sf-field">

                    <label for="search_name">
                        Item Name
                    </label>

                    <input
                        type="text"
                        id="search_name"
                        name="search_name"
                        placeholder="e.g. Sarawak Laksa, Kolo Mee…"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($searchName); ?>"
                    >

                </div>

                <!-- Category field -->
                <div class="sf-field">

                    <label for="search_category">
                        Category
                    </label>

                    <select id="search_category" name="search_category">

                        <option value="">All Categories</option>

                        <?php foreach ($categories as $cat): ?>

                            <option
                                value="<?php echo htmlspecialchars($cat); ?>"
                                <?php echo ($searchCategory === $cat) ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($cat); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Actions -->
                <div class="sf-search-actions">

                    <button type="submit" class="btn btn-primary">
                        Search
                    </button>

                    <?php if ($searched): ?>

                        <a href="smart_feature.php" class="btn btn-secondary">
                            Clear
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>

        <!-- =========================
             RESULTS AREA
             ========================= -->

        <?php if ($searched): ?>

            <section class="sf-results-section">

                <?php if ($noMatch): ?>

                    <!-- ---- NO MATCH ---- -->

                    <div class="sf-no-match">

                        <div class="sf-no-match-icon">
                            <img src="image/icon_no_match.svg" alt="No match">
                        </div>

                        <h3>No matching data available</h3>

                        <p>
                            We couldn't find any approved food items matching
                            your search. Try a different name or category, or
                            check back after more entries have been approved.
                        </p>

                        <a href="smart_feature.php" class="btn btn-secondary">
                            Start a New Search
                        </a>

                    </div>

                <?php else: ?>

                    <!-- ---- RESULTS HEADER ---- -->

                    <div class="sf-results-header">

                        <p class="sf-results-label">SEARCH RESULTS</p>

                        <h3>
                            <?php echo count($results); ?>
                            <?php echo count($results) === 1 ? "item" : "items"; ?>
                            found
                        </h3>

                    </div>

                    <!-- ---- RESULTS GRID ---- -->

                    <div class="sf-results-grid">

                        <?php foreach ($results as $item): ?>

                            <article class="sf-result-card">

                                <!-- Item image -->
                                <div class="sf-card-image">

                                    <?php if (
                                        !empty($item["item_image"]) &&
                                        file_exists(__DIR__ . "/" . $item["item_image"])
                                    ): ?>

                                        <img
                                            src="<?php echo htmlspecialchars($item["item_image"]); ?>"
                                            alt="<?php echo htmlspecialchars($item["item_name"]); ?>"
                                        >

                                    <?php else: ?>

                                        <!-- Placeholder when no image is stored -->
                                        <div class="sf-no-image">
                                            <img src="image/icon_placeholder.svg" alt="No image available">
                                        </div>

                                    <?php endif; ?>

                                    <!-- Category badge -->
                                    <span class="sf-category-badge">
                                        <?php echo htmlspecialchars(strtoupper($item["item_category"])); ?>
                                    </span>

                                </div>

                                <!-- Item details -->
                                <div class="sf-card-body">

                                    <h3 class="sf-item-name">
                                        <?php echo htmlspecialchars($item["item_name"]); ?>
                                    </h3>

                                    <div class="sf-item-meta">

                                        <span class="sf-meta-label">Category</span>
                                        <span class="sf-meta-value">
                                            <?php echo htmlspecialchars($item["item_category"]); ?>
                                        </span>

                                    </div>

                                    <!-- PDF download -->
                                    <?php if (
                                        !empty($item["description_file"]) &&
                                        file_exists(__DIR__ . "/" . $item["description_file"])
                                    ): ?>

                                        <a
                                            href="<?php echo htmlspecialchars($item["description_file"]); ?>"
                                            class="btn btn-primary sf-download-btn"
                                            download
                                            target="_blank"
                                        >
                                            Download Description (PDF)
                                        </a>

                                    <?php else: ?>

                                        <p class="sf-no-pdf">
                                            Description file unavailable.
                                        </p>

                                    <?php endif; ?>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

        <?php else: ?>

            <!-- =========================
                 IDLE STATE — shown before
                 any search is made
                 ========================= -->

            <section class="sf-idle">

                <div class="sf-idle-grid">

                    <div class="sf-idle-step">
                        <div class="sf-idle-icon">
                            <img src="image/icon_step_search.svg" alt="Enter name">
                        </div>
                        <h4>Enter a name</h4>
                        <p>Type part of the dish name — partial matches are supported.</p>
                    </div>

                    <div class="sf-idle-step">
                        <div class="sf-idle-icon">
                            <img src="image/icon_step_filter.svg" alt="Filter by category">
                        </div>
                        <h4>Filter by category</h4>
                        <p>Narrow results to Food, Beverage, Dessert or Other.</p>
                    </div>

                    <div class="sf-idle-step">
                        <div class="sf-idle-icon">
                            <img src="image/icon_step_download.svg" alt="Download description">
                        </div>
                        <h4>Get the description</h4>
                        <p>Download the PDF description straight from the results.</p>
                    </div>

                </div>

            </section>

        <?php endif; ?>

        <!-- =========================
             PAGE ACTIONS
             ========================= -->

        <section class="sf-page-actions">

            <a href="main_menu.php" class="btn btn-secondary">
                ← Back to Explore
            </a>

            <a href="smart_feature_add.php" class="btn btn-primary">
                + Submit a Food Item
            </a>

        </section>

    </main>

    <!-- =========================
         FOOTER
         ========================= -->

    <footer>
        <a href="about.php">About Kuching Bites</a>
    </footer>

</body>
</html>
